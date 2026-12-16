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
     *     numero_estudio_radiologico: string,
     *     importe_letras: string,
     *     centavos: string,
     *     total: string,
     *     a_cuenta: string,
     *     saldo: string,
     *     responsable: string,
     *     responsable_ci: string,
     *     paciente_ci: string,
     *     paciente_fecha_nacimiento: string,
     *     paciente_edad: string,
     *     estudiante_ci: string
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
        $paciente = $historia?->paciente;
        $estudiante = $historia?->estudiante;
        $numerosEstudiosRadiologicos = collect([$caja->solicitudRadiologica])
            ->merge($caja->detalles->pluck('solicitudRadiologica'))
            ->filter(fn ($solicitud): bool => $solicitud?->numero_estudio_diario !== null)
            ->pluck('numero_estudio_diario')
            ->unique()
            ->sort()
            ->implode(', ');

        return [
            'numero' => (string) $caja->recibo,
            'dia' => $fecha->format('d'),
            'mes' => $fecha->format('m'),
            'anio' => $fecha->format('Y'),
            'importe' => $this->monto((float) $caja->cancelado),
            'paciente' => $this->nombreEnMayusculas($paciente?->nombre_completo ?: $caja->paciente_nombre_completo),
            'estudiante' => $this->nombreEnMayusculas($estudiante?->nombre_completo),
            'curso' => $caja->grado ?: $this->curso($curso),
            'docente' => $this->nombreEnMayusculas($historia?->docente?->nombre_completo),
            'orden_trabajo' => $concepto,
            'numero_estudio_radiologico' => $numerosEstudiosRadiologicos,
            'importe_letras' => $this->importeEnLetras((float) $caja->cancelado),
            'centavos' => str_pad((string) $centavos, 2, '0', STR_PAD_LEFT),
            'total' => $this->monto((float) $caja->costo_total),
            'a_cuenta' => $this->monto($totalPagado),
            'saldo' => $this->monto($saldo),
            'responsable' => $this->nombreEnMayusculas($caja->usuario?->nombre_completo),
            'responsable_ci' => (string) ($caja->usuario?->ci ?: '—'),
            'paciente_ci' => (string) ($paciente?->ci ?: ($caja->ci ?: '—')),
            'paciente_fecha_nacimiento' => $paciente?->fecha_nacimiento?->format('d/m/Y') ?? '—',
            'paciente_edad' => $paciente?->edad !== null ? $paciente->edad.' AÑOS' : '—',
            'estudiante_ci' => (string) ($estudiante?->ci ?: '—'),
        ];
    }

    private function nombreEnMayusculas(?string $nombre): string
    {
        $nombreNormalizado = trim((string) $nombre);

        return $nombreNormalizado !== '' ? mb_strtoupper($nombreNormalizado) : '—';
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
