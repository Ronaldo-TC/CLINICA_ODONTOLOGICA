<?php

namespace App\Services;

use App\Models\HistoriaClinica;
use App\Models\InsumoSolicitado;
use App\Models\Notificacion;
use App\Models\SolicitudRadiologica;
use App\Models\TratamientoRealizado;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AprobacionPlanClinico
{
    /**
     * @param  array<int, float|int|string>  $costosRadiologia
     * @return array{tratamientos: int, radiologias: int, insumos: int}
     */
    public function aprobar(HistoriaClinica $historia, Usuario $actor, array $costosRadiologia): array
    {
        abort_unless(
            $actor->canAny(['atenciones.autorizar', 'atenciones.gestionar'])
                && (AccesoClinico::esAdministrador($actor) || AccesoClinico::supervisaHistoria($actor, $historia)),
            403,
            'Solo el docente responsable puede aprobar este plan clínico.',
        );

        $resultado = DB::transaction(function () use ($historia, $actor, $costosRadiologia): array {
            $historia = HistoriaClinica::query()->lockForUpdate()->findOrFail($historia->id);
            $this->exigirHistoriaActiva($historia);

            $tratamientos = TratamientoRealizado::query()
                ->where('historia_clinica_id', $historia->id)
                ->whereIn('estado', ['pendiente', 'propuesta'])
                ->whereNull('autorizado_por')
                ->with('tratamiento')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($tratamientos as $tratamiento) {
                if (! $tratamiento->tratamiento?->precio_asignado || $tratamiento->tratamiento->costo === null) {
                    throw ValidationException::withMessages([
                        'tratamientos' => 'Caja debe configurar el precio de todos los tratamientos antes de aprobar el plan.',
                    ]);
                }

                $tratamiento->update([
                    'estado' => 'autorizado',
                    'costo_cobrado' => $tratamiento->tratamiento->costo,
                    'autorizado_por' => $actor->id,
                    'fecha_autorizacion' => now(),
                ]);
            }

            $radiologias = SolicitudRadiologica::query()
                ->where('historia_clinica_id', $historia->id)
                ->whereIn('estado', [SolicitudRadiologica::PENDIENTE, SolicitudRadiologica::OBSERVADA])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($radiologias as $radiologia) {
                $costo = isset($costosRadiologia[$radiologia->id]) ? (float) $costosRadiologia[$radiologia->id] : 0;
                if ($costo <= 0) {
                    throw ValidationException::withMessages([
                        "radiologias.{$radiologia->id}" => 'Indique el costo de cada estudio radiológico pendiente.',
                    ]);
                }

                $radiologia->update([
                    'estado' => SolicitudRadiologica::AUTORIZADA,
                    'costo_autorizado' => $costo,
                    'observacion' => null,
                    'revisado_por' => $actor->id,
                    'fecha_revision' => now(),
                ]);
            }

            $insumos = InsumoSolicitado::query()
                ->where('historia_clinica_id', $historia->id)
                ->where('tipo_solicitud', 'clinica')
                ->where('estado', InsumoSolicitado::ESTADO_PENDIENTE)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($insumos as $insumo) {
                if (! $insumo->tratamiento_realizado_id
                    || ! TratamientoRealizado::query()
                        ->whereKey($insumo->tratamiento_realizado_id)
                        ->where('historia_clinica_id', $historia->id)
                        ->whereIn('estado', ['autorizado', 'en_proceso'])
                        ->exists()) {
                    throw ValidationException::withMessages([
                        'insumos' => 'Cada solicitud de insumos debe pertenecer a un tratamiento incluido en el plan.',
                    ]);
                }

                $insumo->update([
                    'estado' => InsumoSolicitado::ESTADO_AUTORIZADO,
                    'autorizado' => true,
                    'docente_autoriza' => true,
                    'docente_id' => $actor->id,
                    'fecha_autorizacion' => now(),
                ]);
            }

            return [
                'tratamientos' => $tratamientos->count(),
                'radiologias' => $radiologias->count(),
                'insumos' => $insumos->count(),
            ];
        });

        if (array_sum($resultado) > 0) {
            NotificacionService::a(
                $historia->estudiante_id,
                Notificacion::TIPO_SOLICITUD_AUTORIZADA,
                'Plan clínico aprobado',
                'El docente aprobó tratamientos, radiología e insumos. Caja ya puede realizar el cobro único.',
                route('estudiante.historia', $historia->id),
            );
            NotificacionService::aRol(
                'cajas',
                Notificacion::TIPO_SOLICITUD_AUTORIZADA,
                'Plan clínico listo para cobro',
                'Ficha #'.$historia->admision_id.' con servicios autorizados pendientes de pago.',
                route('cajas.index'),
            );
        }

        return $resultado;
    }

    private function exigirHistoriaActiva(HistoriaClinica $historia): void
    {
        if (! $historia->autorizado || $historia->fecha_fin !== null
            || in_array($historia->estado, ['cerrada', 'finalizada', 'culminada', 'completada', 'cancelada'], true)) {
            throw ValidationException::withMessages([
                'historia' => 'La historia clínica debe estar autorizada y abierta para aprobar el plan.',
            ]);
        }
    }
}
