<?php

namespace App\Services;

use App\Models\Caja;
use App\Models\HistoriaClinica;
use NumberFormatter;

class FormatoRecibo
{
    /**
     * @return array{
     *     numero: string,
     *     dia: string,
     *     mes: string,
     *     anio: string,
     *     importe: string,
     *     paciente: string,
     *     estudiante: string,
     *     curso: string,
     *     docente: string,
     *     orden_trabajo: string,
     *     importe_letras: string,
     *     centavos: string,
     *     total: string,
     *     a_cuenta: string,
     *     saldo: string,
     *     responsable: string,
     *     responsable_ci: string,
     *     paciente_ci: string
     * }
     */
    public function datos(
        Caja $caja,
        ?HistoriaClinica $historia,
        string $concepto,
        float $totalPagado,
        float $saldo,
    ): array {
        $fecha = $caja->created_at ?? now();
        $centavos = (int) round((((float) $caja->cancelado) - floor((float) $caja->cancelado)) * 100);
        $curso = (int) ($caja->clinica?->curso ?? 0);

        return [
            'numero' => (string) $caja->recibo,
            'dia' => $fecha->format('d'),
            'mes' => $fecha->format('m'),
            'anio' => $fecha->format('Y'),
            'importe' => $this->monto((float) $caja->cancelado),
            'paciente' => $historia?->paciente?->nombre_completo ?: ($caja->paciente_nombre_completo ?: '—'),
            'estudiante' => $historia?->estudiante?->nombre_completo ?: '—',
            'curso' => $caja->grado ?: $this->curso($curso),
            'docente' => $historia?->docente?->nombre_completo ?: '—',
            'orden_trabajo' => $concepto,
            'importe_letras' => $this->importeEnLetras((float) $caja->cancelado),
            'centavos' => str_pad((string) $centavos, 2, '0', STR_PAD_LEFT),
            'total' => $this->monto((float) $caja->costo_total),
            'a_cuenta' => $this->monto($totalPagado),
            'saldo' => $this->monto($saldo),
            'responsable' => $caja->usuario?->nombre_completo ?: '—',
            'responsable_ci' => (string) ($caja->usuario?->ci ?: '—'),
            'paciente_ci' => (string) ($historia?->paciente?->ci ?: ($caja->ci ?: '—')),
        ];
    }

    private function importeEnLetras(float $monto): string
    {
        $formatter = new NumberFormatter('es_BO', NumberFormatter::SPELLOUT);
        $texto = $formatter->format((int) floor($monto));

        return mb_strtoupper($texto !== false ? $texto : (string) floor($monto));
    }

    private function monto(float $monto): string
    {
        return number_format($monto, 2, '.', ',');
    }

    private function curso(int $curso): string
    {
        return match ($curso) {
            3 => '3er Año',
            4 => '4to Año',
            5 => '5to Año',
            default => $curso > 0 ? (string) $curso : '—',
        };
    }
}
