<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Spatie\Browsershot\Browsershot;
use Spatie\LaravelPdf\Facades\Pdf;

class ReportePdf
{
    /** @param array<string, mixed> $datos */
    public function responder(string $vista, array $datos, Request $request, string $nombre): Response
    {
        $request->validate([
            'formato' => ['nullable', Rule::in(['html', 'pdf'])],
        ]);
        $esPdf = $request->input('formato') === 'pdf';
        $datos['esPdf'] = $esPdf;
        $parametrosReporte = array_merge(
            $request->route()->parameters(),
            $request->except(['formato', 'visualizar']),
        );
        $datos['descargarPdf'] = route($request->route()->getName(), array_merge(
            $parametrosReporte, ['formato' => 'pdf']
        ));
        $cabeceras = ['Cache-Control' => 'private, no-store', 'Pragma' => 'no-cache', 'X-Content-Type-Options' => 'nosniff'];
        if (! $esPdf) {
            return response()->view($vista, $datos, 200, $cabeceras);
        }

        if (! is_file(base_path('node_modules/puppeteer/package.json'))) {
            return $this->vistaImprimible($vista, $datos, $cabeceras);
        }

        $pdf = Pdf::view($vista, $datos)
            ->margins(7, 7, 10, 7)
            ->footerView('reportes.footer', ['codigo' => $datos['codigo']])
            ->dontCache()
            ->waitUntilReady('window.pdfReady === true', 20000)
            ->withBrowsershot(function (Browsershot $browser): void {
                $browser->timeout(60)
                    ->setNodeModulePath(base_path('node_modules'))
                    ->blockUrls(['http://', 'https://']);

                // FIX crashpad_handler: directorio escribible para Chrome
                $crashpadDir = $this->crashpadDir();
                $browser->setEnvironmentOptions([
                    'XDG_CONFIG_HOME' => $crashpadDir,
                    'XDG_CACHE_HOME' => $crashpadDir,
                    'HOME' => $crashpadDir,
                ]);

                if ($chromePath = $this->chromePath()) {
                    $browser->setChromePath($chromePath);
                }
            });

        if (($datos['tamanoPapel'] ?? 'a4') === 'oficio') {
            $pdf->paperSize(216, 330, 'mm');
        } else {
            $pdf->format('a4');
        }

        if ($datos['horizontal'] ?? false) {
            $pdf->landscape();
        }

        $pdf = $pdf->name($nombre)->download();

        try {
            return $pdf->headers($cabeceras)->toResponse($request);
        } catch (\Throwable $e) {
            return $this->vistaImprimible($vista, $datos, $cabeceras);
        }
    }

    private function vistaImprimible(string $vista, array $datos, array $cabeceras): Response
    {
        $datos['esPdf'] = false;
        $datos['pdfNoDisponible'] = true;

        return response()->view($vista, $datos, 200, $cabeceras);
    }

    /**
     * Directorio escribible para que Chrome/Crashpad guarde su base de datos.
     * Sin esto, Chrome falla con "chrome_crashpad_handler: --database is required"
     * cuando corre bajo www-data en un servidor sin $HOME válido.
     */
    private function crashpadDir(): string
    {
        // 1) Preferido: storage/app/chromium (escribible por www-data en producción)
        $dir = storage_path('app/chromium');

        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            // 2) Fallback: /tmp/.chromium
            $dir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'.chromium';
            if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
                // 3) Último recurso: /tmp directo
                $dir = sys_get_temp_dir();
            }
        }

        return $dir;
    }

    private function chromePath(): ?string
    {
        $configuredPath = config('laravel-pdf.browsershot.chrome_path');
        if (is_string($configuredPath) && is_file($configuredPath)) {
            return $configuredPath;
        }

        foreach ([
            'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
            'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
        ] as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}
