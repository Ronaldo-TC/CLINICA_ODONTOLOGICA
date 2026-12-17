<?php

namespace App\Services;

use App\Models\Especialidad;
use App\Models\HistoriaClinica;
use App\Models\InsumoSolicitado;
use App\Models\OdontogramaHallazgo;
use App\Models\SesionAtencion;
use App\Models\Tratamiento;
use App\Models\TratamientoRealizado;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FlujoTratamiento
{
    /** @param array<int, string> $permisos */
    public function exigirPermiso(Usuario $usuario, array $permisos): void
    {
        foreach ($permisos as $permiso) {
            if ($usuario->can($permiso)) {
                return;
            }
        }
        abort(403, 'No tiene permiso para esta operación clínica.');
    }

    public function tratamientosVisibles(Usuario $usuario): Builder
    {
        return TratamientoRealizado::query()->whereHas('historiaClinica', function (Builder $query) use ($usuario): void {
            AccesoClinico::historias($query, $usuario);
        });
    }

    public function sesionesVisibles(Usuario $usuario): Builder
    {
        return SesionAtencion::query()->where(function (Builder $query) use ($usuario): void {
            $query->whereHas('historiaClinica', function (Builder $historia) use ($usuario): void {
                AccesoClinico::historias($historia, $usuario);
            })->orWhere(function (Builder $legacy) use ($usuario): void {
                $legacy->whereNull('historia_clinica_id')
                    ->whereHas('tratamientoRealizado.historiaClinica', function (Builder $historia) use ($usuario): void {
                        AccesoClinico::historias($historia, $usuario);
                    });
            });
        });
    }

    public function exigirLectura(TratamientoRealizado $tratamiento, Usuario $usuario): void
    {
        $this->exigirPermiso($usuario, ['atenciones.ver', 'atenciones.gestionar']);
        abort_unless(AccesoClinico::puedeVerHistoria($tratamiento->historiaClinica, $usuario), 403);
    }

    /** @param array<string, mixed> $datos */
    public function proponer(Usuario $usuario, array $datos): TratamientoRealizado
    {
        $this->exigirPermiso($usuario, ['atenciones.crear', 'atenciones.gestionar']);

        return DB::transaction(function () use ($usuario, $datos): TratamientoRealizado {
            $historia = HistoriaClinica::query()->lockForUpdate()->findOrFail($datos['historia_clinica_id']);
            $this->exigirEstudiante($historia, $usuario);
            $this->exigirHistoriaActiva($historia);
            $this->exigir($historia->tieneAvanceAutorizadoDisponible(), 'historia_clinica_id', 'El docente debe aprobar un avance nuevo para cada tratamiento que desea proponer.');
            $sesion = $this->avanceDisponibleParaTratamiento($historia, isset($datos['sesion_atencion_id']) ? (int) $datos['sesion_atencion_id'] : null);
            $catalogo = Tratamiento::query()->findOrFail($datos['tratamiento_id']);
            $this->exigir($catalogo->precio_asignado, 'tratamiento_id', 'Caja debe asignar el precio del tratamiento antes de registrar una atención.');
            $this->exigir((int) $catalogo->clinica_id === (int) $historia->clinica_id, 'tratamiento_id', 'El tratamiento debe pertenecer a la especialidad de la historia clínica.');

            $registro = TratamientoRealizado::query()->create([
                'historia_clinica_id' => $historia->id,
                'tratamiento_id' => $catalogo->id,
                'clinica_id' => $historia->clinica_id,
                'pieza_dental' => $datos['pieza_dental'] ?? null,
                'observacion' => $datos['observacion'] ?? null,
                'costo_cobrado' => $catalogo->costo,
                'estado' => 'pendiente',
            ]);
            $sesion->update(['tratamiento_realizado_id' => $registro->id]);

            return $registro;
        });
    }

    /** @param array<string, mixed> $datos */
    public function editarPropuesta(TratamientoRealizado $tratamiento, Usuario $usuario, array $datos): TratamientoRealizado
    {
        $this->exigirPermiso($usuario, ['atenciones.editar', 'atenciones.gestionar']);

        return DB::transaction(function () use ($tratamiento, $usuario, $datos): TratamientoRealizado {
            $tratamiento = $this->bloquear($tratamiento);
            $this->exigirEstudiante($tratamiento->historiaClinica, $usuario);
            $this->exigirHistoriaActiva($tratamiento->historiaClinica);
            $this->exigir(in_array($tratamiento->estado, ['pendiente', 'propuesta', 'rechazado'], true) && ! $tratamiento->estaAutorizado(), 'estado', 'Solo puede editar una propuesta pendiente o rechazada.');
            $catalogo = Tratamiento::query()->findOrFail($datos['tratamiento_id']);
            $this->exigir($catalogo->precio_asignado, 'tratamiento_id', 'Caja debe asignar el precio del tratamiento antes de registrar una atención.');
            $this->exigir((int) $catalogo->clinica_id === (int) $tratamiento->clinica_id, 'tratamiento_id', 'El tratamiento debe pertenecer a la especialidad de la historia clínica.');
            $sesion = $tratamiento->sesionesAtencion()->lockForUpdate()->first();
            if (! $sesion) {
                $sesion = $this->avanceDisponibleParaTratamiento($tratamiento->historiaClinica);
            }
            $tratamiento->update([
                'tratamiento_id' => $catalogo->id,
                'costo_cobrado' => $catalogo->costo,
                'pieza_dental' => $datos['pieza_dental'] ?? null,
                'observacion' => $datos['observacion'] ?? null,
                'estado' => 'pendiente',
            ]);
            $sesion->update(['tratamiento_realizado_id' => $tratamiento->id]);

            return $tratamiento;
        });
    }

    public function autorizar(TratamientoRealizado $tratamiento, Usuario $usuario): TratamientoRealizado
    {
        $this->exigirPermiso($usuario, ['atenciones.autorizar', 'atenciones.gestionar']);

        return DB::transaction(function () use ($tratamiento, $usuario): TratamientoRealizado {
            $tratamiento = $this->bloquear($tratamiento);
            $this->exigirDocente($tratamiento->historiaClinica, $usuario);
            $this->exigirHistoriaActiva($tratamiento->historiaClinica);
            $this->exigir(in_array($tratamiento->estado, ['pendiente', 'propuesta'], true) && ! $tratamiento->estaAutorizado(), 'estado', 'Solo puede aprobar una propuesta pendiente.');
            $catalogo = $tratamiento->tratamiento()->lockForUpdate()->firstOrFail();
            $this->exigir($catalogo->precio_asignado, 'tratamiento_id', 'Caja debe asignar el precio del tratamiento antes de aprobarlo.');
            $tratamiento->update([
                'estado' => 'autorizado',
                'costo_cobrado' => $catalogo->costo,
                'autorizado_por' => $usuario->id,
                'fecha_autorizacion' => now(),
            ]);

            return $tratamiento;
        });
    }

    public function rechazar(TratamientoRealizado $tratamiento, Usuario $usuario, string $motivo): TratamientoRealizado
    {
        $this->exigirPermiso($usuario, ['atenciones.autorizar', 'atenciones.gestionar']);

        return DB::transaction(function () use ($tratamiento, $usuario, $motivo): TratamientoRealizado {
            $tratamiento = $this->bloquear($tratamiento);
            $this->exigirDocente($tratamiento->historiaClinica, $usuario);
            $this->exigirHistoriaActiva($tratamiento->historiaClinica);
            $this->exigir(in_array($tratamiento->estado, ['pendiente', 'propuesta'], true) && ! $tratamiento->estaAutorizado(), 'estado', 'Solo puede rechazar una propuesta pendiente.');
            $tratamiento->update([
                'estado' => 'rechazado',
                'observacion' => trim((string) $tratamiento->observacion)."\n\nMotivo de rechazo docente: ".trim($motivo),
            ]);

            return $tratamiento;
        });
    }

    public function eliminarPropuesta(TratamientoRealizado $tratamiento, Usuario $usuario): void
    {
        $this->exigirPermiso($usuario, ['atenciones.editar', 'atenciones.gestionar']);

        DB::transaction(function () use ($tratamiento, $usuario): void {
            $tratamiento = $this->bloquear($tratamiento);
            $this->exigirEstudiante($tratamiento->historiaClinica, $usuario);
            $this->exigirHistoriaActiva($tratamiento->historiaClinica);
            $this->exigir(in_array($tratamiento->estado, ['pendiente', 'propuesta', 'rechazado'], true) && ! $tratamiento->estaAutorizado(), 'estado', 'Solo puede eliminar una propuesta que todavía no fue aprobada.');
            $sesiones = $tratamiento->sesionesAtencion()->lockForUpdate()->get();
            $this->exigir(
                $sesiones->every(fn (SesionAtencion $sesion): bool => $sesion->autorizado && $sesion->autorizado_por !== null && $sesion->fecha_autorizacion !== null)
                && ! $tratamiento->cajaDetalles()->exists()
                && ! $tratamiento->cajas()->exists()
                && ! $tratamiento->insumosUsados()->exists()
                && ! InsumoSolicitado::query()->where('tratamiento_realizado_id', $tratamiento->id)->exists()
                && ! OdontogramaHallazgo::query()->where('tratamiento_realizado_id', $tratamiento->id)->exists(),
                'estado',
                'La propuesta tiene registros clínicos, pagos o insumos asociados y no puede eliminarse.',
            );
            $sesiones->each->update(['tratamiento_realizado_id' => null]);
            $tratamiento->delete();
        });
    }

    public function tienePago(TratamientoRealizado $tratamiento): bool
    {
        return $tratamiento->resumenPago()['estado'] === 'pagado';
    }

    /** @param array<string, mixed> $datos */
    public function registrarSesion(HistoriaClinica $historia, Usuario $usuario, array $datos): SesionAtencion
    {
        $this->exigirPermiso($usuario, ['historias.editar', 'historias.gestionar']);

        return DB::transaction(function () use ($historia, $usuario, $datos): SesionAtencion {
            $historia = HistoriaClinica::query()->lockForUpdate()->findOrFail($historia->id);
            $this->exigirEstudiante($historia, $usuario);
            $this->exigirHistoriaActiva($historia);

            $tratamiento = null;
            if (! empty($datos['tratamiento_realizado_id'])) {
                $tratamiento = TratamientoRealizado::query()
                    ->whereKey((int) $datos['tratamiento_realizado_id'])
                    ->where('historia_clinica_id', $historia->id)
                    ->lockForUpdate()
                    ->first();

                $this->exigir($tratamiento !== null, 'tratamiento_realizado_id', 'El tratamiento no pertenece a esta historia clÃ­nica.');
                $this->exigir(! $tratamiento->estaCerrado(), 'tratamiento_realizado_id', 'El tratamiento ya estÃ¡ cerrado y no admite avances.');
            }

            return $historia->sesionesAtencion()->create([
                'tratamiento_realizado_id' => $tratamiento?->id,
                'fecha' => $datos['fecha'],
                'descripcion' => $datos['accion_clinica'],
                'diagnostico' => $datos['diagnostico'],
                'accion_clinica' => $datos['accion_clinica'],
                'estudiante_id' => $historia->estudiante_id,
                'docente_id' => $historia->docente_id,
                'autorizado' => false,
            ]);
        });
    }

    /** @param array<string, mixed> $datos */
    public function editarSesion(SesionAtencion $sesion, Usuario $usuario, array $datos): SesionAtencion
    {
        $this->exigirPermiso($usuario, ['historias.editar', 'historias.gestionar']);

        return DB::transaction(function () use ($sesion, $usuario, $datos): SesionAtencion {
            $sesion = SesionAtencion::query()->with(['historiaClinica', 'tratamientoRealizado.historiaClinica'])->lockForUpdate()->findOrFail($sesion->id);
            $historia = $this->historiaDeSesion($sesion);
            $this->exigirEstudiante($historia, $usuario);
            $this->exigirHistoriaActiva($historia);
            $this->exigir(! $sesion->autorizado && $sesion->autorizado_por === null, 'autorizado', 'Un avance autorizado forma parte del historial y no puede modificarse.');
            $sesion->update([
                'fecha' => $datos['fecha'],
                'descripcion' => $datos['accion_clinica'],
                'diagnostico' => $datos['diagnostico'],
                'accion_clinica' => $datos['accion_clinica'],
            ]);

            return $sesion;
        });
    }

    public function autorizarSesion(SesionAtencion $sesion, Usuario $usuario, ?string $observacion): SesionAtencion
    {
        $this->exigirPermiso($usuario, ['historias.autorizar', 'historias.gestionar']);

        return DB::transaction(function () use ($sesion, $usuario, $observacion): SesionAtencion {
            $sesion = SesionAtencion::query()->with(['historiaClinica', 'tratamientoRealizado.historiaClinica'])->lockForUpdate()->findOrFail($sesion->id);
            $historia = $this->historiaDeSesion($sesion);
            $this->exigirDocente($historia, $usuario, $sesion->docente_id);
            $this->exigirHistoriaActiva($historia);
            $this->exigir(! $sesion->autorizado && $sesion->autorizado_por === null, 'autorizado', 'El avance ya fue autorizado.');
            $sesion->update([
                'autorizado' => true,
                'autorizado_por' => $usuario->id,
                'fecha_autorizacion' => now(),
                'observacion_docente' => $observacion,
            ]);

            return $sesion;
        });
    }

    public function finalizar(TratamientoRealizado $tratamiento, Usuario $usuario): TratamientoRealizado
    {
        $this->exigirPermiso($usuario, ['atenciones.editar', 'atenciones.gestionar']);

        return DB::transaction(function () use ($tratamiento, $usuario): TratamientoRealizado {
            $tratamiento = $this->bloquear($tratamiento);
            $this->exigirEstudiante($tratamiento->historiaClinica, $usuario, false);
            $this->exigirAtencion($tratamiento);
            $tratamiento->update(['estado' => 'finalizado', 'finalizado_por' => $usuario->id, 'fecha_finalizacion' => now()]);

            return $tratamiento;
        });
    }

    public function culminar(TratamientoRealizado $tratamiento, Usuario $usuario): TratamientoRealizado
    {
        $this->exigirPermiso($usuario, ['atenciones.autorizar', 'atenciones.gestionar']);

        return DB::transaction(function () use ($tratamiento, $usuario): TratamientoRealizado {
            $tratamiento = $this->bloquear($tratamiento);
            $this->exigirDocente($tratamiento->historiaClinica, $usuario);
            $this->exigir($tratamiento->estado === 'finalizado' && $tratamiento->finalizado_por !== null && $tratamiento->fecha_finalizacion !== null, 'estado', 'El estudiante debe finalizar el tratamiento antes de su culminación docente.');
            $tratamiento->update(['estado' => 'culminado', 'culminado_por' => $usuario->id, 'fecha_culminacion' => now(), 'fecha_fin' => today()]);

            return $tratamiento;
        });
    }

    private function bloquear(TratamientoRealizado $tratamiento): TratamientoRealizado
    {
        return TratamientoRealizado::query()->lockForUpdate()->findOrFail($tratamiento->id);
    }

    private function avanceDisponibleParaTratamiento(HistoriaClinica $historia, ?int $sesionId = null): SesionAtencion
    {
        $query = $historia->sesionesAtencion()
            ->whereNull('tratamiento_realizado_id')
            ->where('autorizado', true)
            ->whereNotNull('autorizado_por')
            ->whereNotNull('fecha_autorizacion')
            ->orderBy('id')
            ->lockForUpdate();

        if ($sesionId !== null) {
            $query->whereKey($sesionId);
        }

        $sesion = $query->first();
        $this->exigir($sesion !== null, 'sesion_atencion_id', 'Seleccione un avance autorizado y disponible para este tratamiento.');

        return $sesion;
    }

    private function historiaDeSesion(SesionAtencion $sesion): HistoriaClinica
    {
        $historia = $sesion->historiaClinica ?? $sesion->tratamientoRealizado?->historiaClinica;

        if (! $historia) {
            throw ValidationException::withMessages([
                'historia_clinica_id' => 'El avance no estÃ¡ vinculado a una historia clÃ­nica.',
            ]);
        }

        return $historia;
    }

    private function exigirEstudiante(HistoriaClinica $historia, Usuario $usuario, bool $permitirAdministrador = true): void
    {
        if ($permitirAdministrador && $usuario->hasAnyRole(['admin', 'subadmin', 'director'])) {
            return;
        }
        abort_unless((int) $historia->estudiante_id === (int) $usuario->id && $usuario->hasAnyRole(['estudiante', 'interno']), 403, 'Esta atención corresponde a otro estudiante.');
        $this->exigirEspecialidad($historia, $usuario);
    }

    private function exigirDocente(HistoriaClinica $historia, Usuario $usuario, ?int $docenteSesion = null): void
    {
        if ($usuario->hasAnyRole(['admin', 'subadmin', 'director'])) {
            return;
        }

        $esDocenteAsignado = $usuario->hasAnyRole(['docente', 'jefe-catedra'])
            && ((int) $historia->docente_id === (int) $usuario->id || $docenteSesion === $usuario->id);
        $esJefeDeCatedraDeLaClinica = AccesoClinico::supervisaClinica($usuario, $historia->clinica_id);

        abort_unless($esDocenteAsignado || $esJefeDeCatedraDeLaClinica, 403, 'Solo el docente asignado o el jefe de cátedra de la clínica puede autorizar esta atención.');
        $this->exigirEspecialidad($historia, $usuario);
    }

    private function exigirEspecialidad(HistoriaClinica $historia, Usuario $usuario): void
    {
        abort_unless(Especialidad::query()->where('usuario_id', $usuario->id)->where('clinica_id', $historia->clinica_id)->where('habilitado', true)->exists(), 403, 'Su especialidad debe estar habilitada.');
    }

    private function exigirHistoriaActiva(HistoriaClinica $historia): void
    {
        $this->exigir((bool) $historia->autorizado && $historia->fecha_fin === null
            && ! in_array($historia->estado, ['cerrada', 'finalizada', 'culminada', 'completada', 'cancelada', 'completado', 'culminado', 'cancelado'], true),
            'historia_clinica_id', 'La historia clínica debe estar autorizada y abierta.');
    }

    private function exigirAtencion(TratamientoRealizado $tratamiento): void
    {
        $this->exigirHistoriaActiva($tratamiento->historiaClinica);
        $this->exigir($tratamiento->estaAutorizado() && in_array($tratamiento->estado, ['autorizado', 'en_proceso'], true), 'estado', 'El tratamiento debe estar autorizado y abierto para registrar avances.');
        $this->exigir($this->tienePago($tratamiento), 'pago', 'Complete el pago del tratamiento en Cajas antes de iniciar la atención.');
    }

    private function exigir(bool $condicion, string $campo, string $mensaje): void
    {
        if (! $condicion) {
            throw ValidationException::withMessages([$campo => $mensaje]);
        }
    }
}
