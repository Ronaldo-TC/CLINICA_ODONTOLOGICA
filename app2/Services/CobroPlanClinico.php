<?php

namespace App\Services;

use App\Models\Caja;
use App\Models\HistoriaClinica;
use App\Models\Notificacion;
use App\Models\SolicitudRadiologica;
use App\Models\TratamientoRealizado;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CobroPlanClinico
{
    /**
     * @param  array<int, array{tipo: string, id: int}>  $items
     */
    public function cobrar(int $ficha, array $items, Usuario $actor, ?string $tipoPago): Caja
    {
        abort_unless($actor->canAny(['cajas.crear', 'cajas.gestionar']), 403);

        $recibo = DB::transaction(function () use ($ficha, $items, $actor, $tipoPago): Caja {
            $historias = HistoriaClinica::query()
                ->where('admision_id', $ficha)
                ->with('paciente')
                ->lockForUpdate()
                ->get();

            if ($historias->isEmpty()) {
                throw ValidationException::withMessages(['ficha' => 'No se encontró una historia clínica para esta ficha.']);
            }

            $historiaIds = $historias->modelKeys();
            $paciente = $historias->first()->paciente;
            $detalles = [];

            foreach ($items as $index => $item) {
                if ($item['tipo'] === 'tratamiento') {
                    $tratamiento = TratamientoRealizado::query()
                        ->with('tratamiento')
                        ->whereIn('historia_clinica_id', $historiaIds)
                        ->lockForUpdate()
                        ->find($item['id']);
                    if (! $tratamiento || ! $tratamiento->estaAutorizado()
                        || ! in_array($tratamiento->estado, ['autorizado', 'en_proceso'], true)) {
                        throw ValidationException::withMessages(["items.{$index}" => 'El tratamiento no pertenece a la ficha o no está autorizado.']);
                    }

                    $pago = $tratamiento->resumenPago();
                    if ($pago['saldo'] <= 0) {
                        throw ValidationException::withMessages(["items.{$index}" => 'El tratamiento seleccionado ya está pagado.']);
                    }

                    $detalles[] = [
                        'tratamiento_realizado_id' => $tratamiento->id,
                        'solicitud_radiologica_id' => null,
                        'clinica_id' => $tratamiento->clinica_id,
                        'concepto' => $tratamiento->tratamiento->nombre,
                        'monto' => $pago['saldo'],
                        'historia_clinica_id' => $tratamiento->historia_clinica_id,
                    ];
                } else {
                    $radiologia = SolicitudRadiologica::query()
                        ->whereIn('historia_clinica_id', $historiaIds)
                        ->lockForUpdate()
                        ->find($item['id']);
                    if (! $radiologia || $radiologia->estado !== SolicitudRadiologica::AUTORIZADA || $radiologia->costo_autorizado === null) {
                        throw ValidationException::withMessages(["items.{$index}" => 'El estudio radiológico no pertenece a la ficha o no está autorizado.']);
                    }

                    $pago = $radiologia->resumenPago();
                    if ($pago['saldo'] <= 0) {
                        throw ValidationException::withMessages(["items.{$index}" => 'El estudio radiológico seleccionado ya está pagado.']);
                    }

                    $radiologia->asignarNumeroEstudio(now());

                    $detalles[] = [
                        'tratamiento_realizado_id' => null,
                        'solicitud_radiologica_id' => $radiologia->id,
                        'clinica_id' => $radiologia->clinica_id,
                        'concepto' => 'Estudio radiológico: '.$radiologia->descripcion,
                        'monto' => $pago['saldo'],
                        'historia_clinica_id' => $radiologia->historia_clinica_id,
                    ];
                }
            }

            $totalCentavos = array_sum(array_map(
                fn (array $detalle): int => $this->centavos((float) $detalle['monto']),
                $detalles,
            ));
            if ($totalCentavos <= 0) {
                throw ValidationException::withMessages(['items' => 'Seleccione al menos un servicio con saldo pendiente.']);
            }

            $primero = $detalles[0];
            $historia = $historias->firstWhere('id', $primero['historia_clinica_id']);
            $numeroRecibo = Caja::siguienteNumeroRecibo()
                ?? throw ValidationException::withMessages(['recibo' => 'Se alcanzó el límite de numeración de recibos.']);
            $total = $totalCentavos / 100;

            $recibo = Caja::query()->create([
                'recibo' => $numeroRecibo,
                'monto' => 0,
                'costo_total' => $total,
                'cancelado' => $total,
                'habilitada' => true,
                'descripcion' => 'Pago consolidado del plan clínico',
                'ci' => ctype_digit((string) $paciente->ci) ? (int) $paciente->ci : 0,
                'tipo' => 'plan_clinico',
                'tipo_pago' => $tipoPago,
                'paciente_id' => $paciente->id,
                'paciente_nombre_completo' => mb_substr($paciente->nombre_completo, 0, 100),
                'tratamiento_id' => null,
                'tratamiento_realizado_id' => null,
                'clinica_id' => $primero['clinica_id'],
                'remision_id' => $historia?->remision_id,
                'usuario_id' => $actor->id,
                'solicitud_radiologica_id' => null,
            ]);

            foreach ($detalles as $detalle) {
                $monto = $this->centavos((float) $detalle['monto']) / 100;
                $recibo->detalles()->create([
                    'tratamiento_realizado_id' => $detalle['tratamiento_realizado_id'],
                    'solicitud_radiologica_id' => $detalle['solicitud_radiologica_id'],
                    'clinica_id' => $detalle['clinica_id'],
                    'concepto' => mb_substr($detalle['concepto'], 0, 255),
                    'cantidad' => 1,
                    'precio_unitario' => $monto,
                    'monto' => $monto,
                    'pagado' => $monto,
                    'fecha' => today(),
                ]);
            }

            return $recibo->load(['detalles.tratamientoRealizado', 'detalles.solicitudRadiologica']);
        });

        $historiaIds = $recibo->detalles->map(function ($detalle): ?int {
            return $detalle->tratamientoRealizado?->historia_clinica_id
                ?? $detalle->solicitudRadiologica?->historia_clinica_id;
        })->filter()->unique();
        foreach (HistoriaClinica::query()->whereIn('id', $historiaIds)->get() as $historia) {
            foreach (array_filter(array_unique([$historia->estudiante_id, $historia->docente_id])) as $usuarioId) {
                NotificacionService::a(
                    (int) $usuarioId,
                    Notificacion::TIPO_PAGO_RADIOLOGIA,
                    'Plan clínico pagado',
                    'Recibo #'.$recibo->recibo.' por Bs '.number_format((float) $recibo->cancelado, 2).'. Los servicios e insumos ya están habilitados.',
                    route('historias.show', $historia->id),
                );
            }
        }

        return $recibo;
    }

    private function centavos(float $monto): int
    {
        return (int) round($monto * 100);
    }
}
