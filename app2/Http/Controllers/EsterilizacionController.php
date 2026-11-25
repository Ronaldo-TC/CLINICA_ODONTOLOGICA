<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HasCrudAjax;
use App\Models\Clinica;
use App\Models\Esterilizacion;
use App\Models\EsterilizacionCiclo;
use App\Models\HistoriaClinica;
use App\Models\Notificacion;
use App\Models\Usuario;
use App\Services\AccesoClinico;
use App\Services\NotificacionService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EsterilizacionController extends Controller
{
    use HasCrudAjax;

    protected string $modelClass = Esterilizacion::class;

    protected string $viewPrefix = 'esterilizacion';

    protected string $resourceName = 'Solicitud de esterilización';

    protected string $pluralName = 'Solicitudes de esterilización';

    protected string $permissionPrefix = 'esterilizaciones';

    protected int $perPage = 15;

    /* ============================================================
       QUERIES
       ============================================================ */

    protected function buildIndexQuery(Request $request): Builder
    {
        return AccesoClinico::esterilizaciones(Esterilizacion::query(), $request->user())
            ->with([
                'clinica:id,especialidad,modulo',
                'estudiante:id,ci,nombre_completo,habilitado',
                'historiaClinica.paciente:id,nombre,apellido_paterno,apellido_materno',
                'usuario:id,nombre_completo',
                'listoPor:id,nombre_completo',
                'ultimoCiclo',
            ])
            ->orderByDesc('id');
    }

    protected function buildTablaQuery(Request $request): Builder
    {
        $q = $this->buildIndexQuery($request);

        if ($buscar = trim((string) $request->input('buscar'))) {
            $q->where(function (Builder $x) use ($buscar): void {
                $x->where('info', 'like', "%{$buscar}%")
                    ->orWhere('descripcion', 'like', "%{$buscar}%")
                    ->orWhereHas('estudiante', function (Builder $estudiante) use ($buscar): void {
                        $estudiante->where('nombre_completo', 'like', "%{$buscar}%")
                            ->orWhere('ci', 'like', "%{$buscar}%");
                    });
            });
        }

        if ($clinicaId = $request->input('clinica_id')) {
            $q->where('clinica_id', $clinicaId);
        }

        if (($estado = $request->input('estado')) !== null && $estado !== '') {
            match ($estado) {
                'pendiente_recepcion' => $q->whereNull('fecha_entrega')->whereNull('fecha_recojo'),
                'en_proceso' => $q->whereNotNull('fecha_entrega')->whereNull('fecha_recojo')
                    ->whereNull('fecha_lista_recojo')
                    ->where(function (Builder $proceso): void {
                        $proceso->whereDoesntHave('ultimoCiclo')
                            ->orWhereHas('ultimoCiclo', fn (Builder $ciclo): Builder => $ciclo->where('estado', '!=', 'liberado'));
                    }),
                'listo_recojo' => $q->whereNull('fecha_recojo')
                    ->where(function (Builder $listo): void {
                        $listo->whereNotNull('fecha_lista_recojo')
                            ->orWhereHas('ultimoCiclo', fn (Builder $ciclo): Builder => $ciclo->where('estado', 'liberado'));
                    }),
                'entregado' => $q->whereNotNull('fecha_recojo'),
                'deshabilitado', '0' => $q->where('habilitada', false),
                '1' => $q->where('habilitada', true),
                default => $q,
            };
        }

        if ($desde = $request->input('desde')) {
            $q->whereDate('esterilizaciones.created_at', '>=', $desde);
        }

        if ($hasta = $request->input('hasta')) {
            $q->whereDate('esterilizaciones.created_at', '<=', $hasta);
        }

        return $q;
    }

    /* ============================================================
       DATOS EXTRA
       ============================================================ */

    protected function extraIndexData(Request $request): array
    {
        return [
            'estudianteActual' => AccesoClinico::esEstudiante($request->user())
                ? $request->user()->only(['id', 'nombre_completo']) : null,
            'clinicas' => Clinica::orderBy('especialidad')->get(['id', 'especialidad', 'modulo']),
        ];
    }

    protected function extraDatosData($model): array
    {
        return [
            'clinicas' => Clinica::orderBy('especialidad')->get(['id', 'especialidad', 'modulo']),
            'estudiantes' => Usuario::where('habilitado', 1)
                ->whereHas('roles', fn ($q) => $q->whereIn('name', ['estudiante', 'interno']))
                ->orderBy('nombre_completo')
                ->get(['id', 'nombre_completo']),
        ];
    }

    /* ============================================================
       VALIDACIÓN
       ============================================================ */

    protected function validationRules(?int $id): array
    {
        return [
            'remision_id' => ['prohibited'],
            'historia_clinica_id' => ['required', 'integer', 'exists:historias_clinicas,id'],
            'docente_id' => ['prohibited'],
            'cantidad_sobres' => ['required', 'integer', 'min:1', 'max:1000'],
            'cantidad_paquetes' => ['prohibited'],
            'habilitada' => ['nullable', 'boolean'],
            'info' => ['nullable', 'string', 'max:200'],
            'descripcion' => ['nullable', 'string', 'max:200'],
            'fecha_entrega' => ['prohibited'],
            'fecha_lista_recojo' => ['prohibited'],
            'fecha_recojo' => ['prohibited'],
            'lista_por' => ['prohibited'],
            'recogido_por' => ['prohibited'],
            'estudiante_id' => ['nullable', 'integer', 'exists:usuarios,id'],
            'clinica_id' => ['nullable', 'integer', 'exists:clinicas,id'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'cantidad_sobres.required' => 'Indique la cantidad de sobres que entregará.',
            'cantidad_sobres.min' => 'La solicitud debe incluir al menos un sobre.',
            'cantidad_sobres.max' => 'La cantidad de sobres no puede ser mayor a 1000.',
        ];
    }

    /* ============================================================
       HOOKS
       ============================================================ */

    private function normalizarStrings(array $data): array
    {
        foreach (['info', 'descripcion'] as $col) {
            if (array_key_exists($col, $data) && $data[$col] === null) {
                $data[$col] = '';
            }
        }

        return $data;
    }

    protected function beforeStore(array $data): array
    {
        if (AccesoClinico::esEstudiante(request()->user())) {
            $data['estudiante_id'] = request()->user()->id;
        }
        $historia = AccesoClinico::historias(HistoriaClinica::query(), request()->user())
            ->find($data['historia_clinica_id']);

        abort_if($historia === null, 404);

        $data['estudiante_id'] = $historia->estudiante_id;
        $data['clinica_id'] = $historia->clinica_id;
        $data['remision_id'] = $historia->remision_id;
        $estudiante = Usuario::find($data['estudiante_id']);
        if (! $estudiante?->habilitado || ! $estudiante->hasAnyRole(['estudiante', 'interno'])
            || ! $estudiante->especialidades()->where('clinicas.id', $data['clinica_id'])->wherePivot('habilitado', true)->exists()) {
            throw ValidationException::withMessages(['estudiante_id' => 'Seleccione un estudiante o interno habilitado en la clínica.']);
        }
        $data['docente_id'] = null;
        $data['cantidad_sobres'] = (int) $data['cantidad_sobres'];
        $data['cantidad_paquetes'] = 0;
        $data['autorizado'] = false;
        $data['fecha_autorizacion'] = null;
        $data['firma_docente'] = null;
        $data['fecha_entrega'] = null;
        $data['fecha_lista_recojo'] = null;
        $data['fecha_recojo'] = null;
        $data['lista_por'] = null;
        $data['recogido_por'] = null;
        $data = $this->normalizarStrings($data);
        $data['habilitada'] = request()->boolean('habilitada', true) ? 1 : 0;
        $data['usuario_id'] = request()->user()->id;

        return $data;
    }

    protected function afterStore(Model $model): void
    {
        $model->loadMissing(['estudiante:id,nombre_completo', 'clinica:id,especialidad']);

        NotificacionService::aRol(
            ['esterilizacion', 'admin', 'subadmin'],
            Notificacion::TIPO_SOLICITUD_CREADA,
            'Nueva solicitud de esterilización #'.$model->id,
            ($model->estudiante?->nombre_completo ?? 'Un estudiante').' solicitó el servicio para '
                .$model->cantidad_sobres.' sobres en '.($model->clinica?->especialidad ?? 'una clínica').'.',
            route('esterilizacion.control', $model->id),
            request()->user()?->id,
        );
    }

    protected function beforeUpdate($model, array $data): array
    {
        $model = Esterilizacion::lockForUpdate()->findOrFail($model->id);
        abort_if($model->fecha_entrega || $model->fecha_lista_recojo || $model->fecha_preparacion || $model->fecha_recojo || $model->ciclos()->exists(), 422, 'La solicitud ya inició su procesamiento y debe conservarse.');
        $data = $this->beforeStore($data);
        $data = $this->normalizarStrings($data);
        $data['habilitada'] = request()->boolean('habilitada', (bool) $model->habilitada) ? 1 : 0;
        $data['usuario_id'] = $model->usuario_id;

        return $data;
    }

    protected function findOrFail($id): Model
    {
        return $this->buildIndexQuery(request())->findOrFail($id);
    }

    public function control(Request $request, int $esterilizacion): View
    {
        $registro = $this->findOrFail($esterilizacion);
        $registro->load(['historiaClinica.paciente', 'receptor', 'listoPor', 'recogedor', 'ultimoCiclo.responsableLiberacion']);
        $puedeGestionar = $request->user()->can('esterilizaciones.gestionar')
            && $request->user()->hasAnyRole(['admin', 'subadmin', 'director', 'esterilizacion']);

        return view('esterilizacion.control', [
            'registro' => $registro,
            'cicloActual' => $registro->ultimoCiclo,
            'puedeGestionar' => $puedeGestionar,
            'puedeConfirmarRecojo' => AccesoClinico::esEstudiante($request->user())
                && (int) $registro->estudiante_id === (int) $request->user()->id,
        ]);
    }

    public function show(int $esterilizacion): View|JsonResponse
    {
        if ($this->esAjax()) {
            return response()->json(['success' => true, 'registro' => $this->findOrFail($esterilizacion)]);
        }

        return $this->control(request(), $esterilizacion);
    }

    public function destroy(Request $request, int $esterilizacion): JsonResponse
    {
        $this->authorizeAction('eliminar');

        return DB::transaction(function () use ($esterilizacion): JsonResponse {
            $registro = $this->registroBloqueado($esterilizacion);
            [$puedeEliminar, $mensaje] = $this->canDestroy($registro);
            if (! $puedeEliminar) {
                return response()->json(['success' => false, 'message' => $mensaje], 422);
            }
            $registro->delete();

            return response()->json(['success' => true, 'message' => 'Registro de esterilización eliminado correctamente.']);
        });
    }

    public function autorizar(Request $request, int $esterilizacion): RedirectResponse
    {
        $data = $request->validate(['firma_docente' => ['required', 'string', 'max:2000000', 'starts_with:data:image/png;base64,']]);
        DB::transaction(function () use ($request, $esterilizacion, $data): void {
            $registro = $this->registroBloqueado($esterilizacion);
            abort_unless($request->user()->hasAnyRole(['admin', 'subadmin', 'director']) || ($request->user()->hasAnyRole(['docente', 'jefe-catedra']) && (int) $registro->docente_id === $request->user()->id)
                || AccesoClinico::supervisaClinica($request->user(), $registro->clinica_id), 403, 'La firma corresponde al docente asignado o al jefe de cátedra de la clínica.');
            abort_unless($registro->habilitada, 422, 'El control está deshabilitado.');
            abort_if($registro->autorizado || $registro->fecha_recojo, 422, 'El control ya está autorizado o cerrado.');
            $registro->update($data + ['autorizado' => true, 'fecha_autorizacion' => now()]);
        });

        return back()->with('success', 'Material autorizado por el docente.');
    }

    public function movimiento(Request $request, int $esterilizacion): RedirectResponse
    {
        $this->autorizarServicio($request);
        $request->validate(['accion' => ['required', Rule::in(['recibir'])]]);
        DB::transaction(function () use ($request, $esterilizacion): void {
            $registro = $this->registroBloqueado($esterilizacion);
            $this->validarControlActivo($registro);
            abort_if($registro->fecha_entrega, 422, 'La recepción ya se registró.');
            $material = $this->validarMaterialRecibido($request, $registro);
            $registro->update($material + [
                'fecha_entrega' => today(),
                'hora_entrega' => now()->format('H:i:s'),
                'recibido_por' => $request->user()->id,
            ]);
        });

        return back()->with('success', 'Solicitud aceptada e instrumental recibido.');
    }

    public function marcarLista(Request $request, int $esterilizacion): RedirectResponse
    {
        $this->autorizarServicio($request);

        DB::transaction(function () use ($request, $esterilizacion): void {
            $registro = $this->registroBloqueado($esterilizacion);
            $this->validarControlActivo($registro);
            abort_unless($registro->fecha_entrega, 422, 'Primero debe aceptar la solicitud y recibir los sobres.');
            abort_if($registro->estaListaParaRecojo(), 422, 'El instrumental ya está listo para recoger.');

            $registro->update([
                'fecha_lista_recojo' => now(),
                'lista_por' => $request->user()->id,
            ]);
            $this->notificarListaParaRecojo($registro);
        });

        return back()->with('success', 'El instrumental quedó listo para recoger y el estudiante fue notificado.');
    }

    public function confirmarRecojo(Request $request, int $esterilizacion): RedirectResponse
    {
        DB::transaction(function () use ($request, $esterilizacion): void {
            $registro = $this->registroBloqueado($esterilizacion);
            $usuario = $request->user();
            abort_unless(AccesoClinico::esEstudiante($usuario)
                && (int) $registro->estudiante_id === (int) $usuario->id, 403);
            abort_unless($usuario->habilitado, 422, 'El estudiante o interno debe estar habilitado para confirmar el recojo.');
            $this->validarControlActivo($registro);
            abort_unless($registro->estaListaParaRecojo(), 422, 'El instrumental todavía no está listo para recoger.');

            $registro->update([
                'fecha_recojo' => today(),
                'hora_recojo' => now()->format('H:i:s'),
                'recogido_por' => $usuario->id,
            ]);

            NotificacionService::aRol(
                ['esterilizacion', 'admin', 'subadmin'],
                Notificacion::TIPO_SOLICITUD_ENTREGADA,
                'Instrumental recogido #'.$registro->id,
                $usuario->nombre_completo.' confirmó el recojo de su instrumental.',
                route('esterilizacion.control', $registro->id),
                $usuario->id,
            );
        });

        return back()->with('success', 'Recojo confirmado correctamente.');
    }

    public function preparar(Request $request, int $esterilizacion): RedirectResponse
    {
        $this->autorizarServicio($request);
        $data = $request->validate([
            'limpieza_confirmada' => ['required', 'accepted'],
            'inspeccion_confirmada' => ['required', 'accepted'],
            'empaque_confirmado' => ['required', 'accepted'],
            'observacion_preparacion' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $esterilizacion, $data): void {
            $registro = $this->registroBloqueado($esterilizacion);
            $this->validarControlActivo($registro);
            abort_unless($registro->fecha_entrega, 422, 'Registre primero la recepción del material.');
            $ultimoCiclo = $registro->ultimoCiclo;
            abort_if($registro->fecha_preparacion && (! $ultimoCiclo || $ultimoCiclo->estado !== 'rechazado'
                || count($registro->preparaciones ?? []) > $ultimoCiclo->version_preparacion), 422, 'La preparación ya está registrada.');
            $material = empty($registro->codigos_material) ? $this->validarMaterialRecibido($request, $registro) : [];
            $preparaciones = $registro->preparaciones ?? [];
            $preparaciones[] = ['fecha' => now()->toIso8601String(), 'usuario_id' => $request->user()->id,
                'responsable' => $request->user()->nombre_completo, 'observacion' => $data['observacion_preparacion'] ?? null];
            $registro->update($material + ['fecha_preparacion' => now(), 'preparado_por' => $request->user()->id,
                'observacion_preparacion' => $data['observacion_preparacion'] ?? null, 'preparaciones' => $preparaciones]);
        });

        return back()->with('success', 'Limpieza, inspección y empaque registrados.');
    }

    public function registrarCiclo(Request $request, int $esterilizacion): RedirectResponse
    {
        $this->autorizarServicio($request);
        $data = $request->validate([
            'equipo' => ['required', 'string', 'max:100'],
            'numero_carga' => ['required', 'string', 'max:100'],
            'protocolo' => ['required', 'string', 'max:200'],
            'inicio' => ['required', 'date', 'before_or_equal:now'],
            'fin' => ['required', 'date', 'after_or_equal:inicio', 'before_or_equal:now'],
            'temperatura' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:500'],
            'presion' => ['required', 'numeric', 'decimal:0,3', 'min:0', 'max:1000'],
            'minutos_exposicion' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:10080'],
        ]);

        DB::transaction(function () use ($request, $esterilizacion, $data): void {
            $registro = $this->registroBloqueado($esterilizacion);
            $this->validarControlActivo($registro);
            abort_unless($registro->fecha_entrega && $registro->fecha_preparacion && filled($registro->codigos_material), 422, 'Registre la recepción y la preparación antes del ciclo.');
            $ultimoCiclo = $registro->ultimoCiclo;
            abort_if($ultimoCiclo && $ultimoCiclo->estado !== 'rechazado', 422, 'El control ya tiene un ciclo vigente.');
            abort_if($ultimoCiclo && count($registro->preparaciones ?? []) <= $ultimoCiclo->version_preparacion, 422, 'Registre una nueva preparación antes de reprocesar el material.');
            $inicio = Carbon::parse($data['inicio']);
            $fin = Carbon::parse($data['fin']);
            if ($inicio->lt($registro->fecha_preparacion)) {
                throw ValidationException::withMessages(['inicio' => 'El ciclo debe iniciar después de la preparación registrada.']);
            }
            if ((float) $data['minutos_exposicion'] > $inicio->diffInSeconds($fin) / 60) {
                throw ValidationException::withMessages(['minutos_exposicion' => 'La exposición no puede superar la duración del ciclo.']);
            }
            $registro->ciclos()->create($data + ['registrado_por' => $request->user()->id,
                'codigos_material' => $registro->codigos_material, 'estado' => 'registrado',
                'version_preparacion' => count($registro->preparaciones ?? []),
                'preparacion' => collect($registro->preparaciones ?? [])->last()]);
        });

        return back()->with('success', 'Ciclo registrado. Revise sus controles antes de liberar el material.');
    }

    public function revisarCiclo(Request $request, int $esterilizacion, int $ciclo): RedirectResponse
    {
        $this->autorizarServicio($request);
        $data = $request->validate([
            'control_fisico' => ['required', 'boolean'],
            'control_quimico' => ['required', 'boolean'],
            'control_biologico' => ['required', Rule::in(['pendiente', 'conforme', 'no_conforme', 'no_aplica'])],
            'justificacion_biologico' => ['nullable', 'required_if:control_biologico,no_aplica', 'string', 'max:1000'],
            'observaciones' => ['nullable', 'required_if:control_fisico,0', 'required_if:control_quimico,0',
                'required_if:control_biologico,no_conforme', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $esterilizacion, $ciclo, $data): void {
            $registro = $this->registroBloqueado($esterilizacion);
            $this->validarControlActivo($registro);
            $cicloActual = $this->cicloActual($registro, $ciclo);
            abort_unless(in_array($cicloActual->estado, ['registrado', 'pendiente_resultados'], true), 422, 'La revisión final del ciclo se conserva; un ciclo rechazado requiere reprocesamiento.');
            $data['control_fisico'] = $request->boolean('control_fisico');
            $data['control_quimico'] = $request->boolean('control_quimico');
            $rechazado = ! $data['control_fisico'] || ! $data['control_quimico'] || $data['control_biologico'] === 'no_conforme';
            if ($rechazado && blank($data['observaciones'] ?? null)) {
                throw ValidationException::withMessages(['observaciones' => 'Describa el motivo de los controles no conformes.']);
            }
            $estado = $rechazado ? 'rechazado' : ($data['control_biologico'] === 'pendiente' ? 'pendiente_resultados' : 'revisado');
            $revisiones = $cicloActual->revisiones ?? [];
            $revisiones[] = $data + ['fecha' => now()->toIso8601String(), 'usuario_id' => $request->user()->id,
                'responsable' => $request->user()->nombre_completo, 'estado' => $estado];
            $cicloActual->update($data + ['estado' => $estado, 'revisiones' => $revisiones,
                'revisado_por' => $request->user()->id, 'fecha_revision' => now()]);
        });

        return back()->with('success', 'Revisión registrada. Los resultados pendientes o no conformes bloquean la liberación.');
    }

    public function liberar(Request $request, int $esterilizacion, int $ciclo): RedirectResponse
    {
        $this->autorizarServicio($request);
        $request->validate(['empaque_integro' => ['required', 'accepted'], 'confirmar_liberacion' => ['required', 'accepted']]);
        DB::transaction(function () use ($request, $esterilizacion, $ciclo): void {
            $registro = $this->registroBloqueado($esterilizacion);
            $this->validarControlActivo($registro);
            $cicloActual = $this->cicloActual($registro, $ciclo);
            abort_unless($cicloActual->estado === 'revisado' && $cicloActual->fecha_revision && $cicloActual->controlesConformes(), 422, 'El ciclo debe tener controles conformes y una revisión completa.');
            $cicloActual->update(['estado' => 'liberado', 'fecha_liberacion' => now(), 'liberado_por' => $request->user()->id]);
            $registro->update(['fecha_lista_recojo' => now(), 'lista_por' => $request->user()->id]);
            $this->notificarListaParaRecojo($registro);
        });

        return back()->with('success', 'Material liberado y disponible para recojo.');
    }

    private function autorizarServicio(Request $request): void
    {
        abort_unless($request->user()->can('esterilizaciones.gestionar')
            && $request->user()->hasAnyRole(['admin', 'subadmin', 'director', 'esterilizacion']), 403);
    }

    private function registroBloqueado(int $id): Esterilizacion
    {
        return $this->buildIndexQuery(request())->lockForUpdate()->findOrFail($id);
    }

    private function validarControlActivo(Esterilizacion $registro): void
    {
        abort_unless($registro->habilitada, 422, 'El control está deshabilitado.');
        abort_if($registro->fecha_recojo, 422, 'El material ya fue recogido; el control está cerrado.');
    }

    private function notificarListaParaRecojo(Esterilizacion $registro): void
    {
        NotificacionService::a(
            $registro->estudiante_id,
            Notificacion::TIPO_ESTERILIZACION_LISTA,
            'Instrumental listo para recoger',
            'La solicitud de esterilización #'.$registro->id.' terminó el proceso y ya puede ser recogida.',
            route('esterilizacion.control', $registro->id),
        );
    }

    private function cicloActual(Esterilizacion $registro, int $id): EsterilizacionCiclo
    {
        $ciclo = $registro->ciclos()->lockForUpdate()->findOrFail($id);
        abort_unless($registro->ultimoCiclo?->id === $ciclo->id, 422, 'Solo puede operar sobre el último ciclo del control.');

        return $ciclo;
    }

    /** @return array{sobres_recibidos: int, paquetes_recibidos: int, observacion_recepcion: ?string, codigos_material: list<string>} */
    private function validarMaterialRecibido(Request $request, Esterilizacion $registro): array
    {
        $data = $request->validate([
            'sobres_recibidos' => ['required', 'integer', 'min:0', 'max:1000'],
            'paquetes_recibidos' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'observacion_recepcion' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['paquetes_recibidos'] = (int) ($data['paquetes_recibidos'] ?? 0);
        if ($data['sobres_recibidos'] + $data['paquetes_recibidos'] < 1) {
            throw ValidationException::withMessages(['sobres_recibidos' => 'Reciba al menos un sobre o paquete.']);
        }
        $codigos = [];
        foreach (['S' => (int) $data['sobres_recibidos'], 'P' => (int) $data['paquetes_recibidos']] as $tipo => $cantidad) {
            for ($numero = 1; $numero <= $cantidad; $numero++) {
                $codigos[] = 'EST-'.$registro->id.'-'.$tipo.$numero;
            }
        }

        return ['sobres_recibidos' => (int) $data['sobres_recibidos'], 'paquetes_recibidos' => (int) $data['paquetes_recibidos'],
            'observacion_recepcion' => $data['observacion_recepcion'] ?? null, 'codigos_material' => $codigos];
    }

    protected function canDestroy($model): array
    {
        $model = Esterilizacion::findOrFail($model->id);
        if ($model->fecha_entrega || $model->fecha_lista_recojo || $model->fecha_preparacion || $model->fecha_recojo || $model->ciclos()->exists()) {
            return [false, 'La solicitud de esterilización ya tiene movimientos y debe conservarse.'];
        }
        if ($model->autorizaciones()->count() > 0) {
            return [false, 'No se puede eliminar: tiene autorizaciones asociadas.'];
        }

        return [true, ''];
    }

    /* ============================================================
       BÚSQUEDA AJAX
       ============================================================ */

    public function buscarUsuarios(Request $request)
    {
        $this->authorizeAction('ver');
        $q = trim((string) $request->input('q'));
        $rol = $request->input('rol', 'estudiante');

        $roles = match ($rol) {
            'estudiante' => ['estudiante', 'interno'],
            'responsable' => ['docente', 'jefe-catedra', 'esterilizacion'],
            default => [],
        };

        if (empty($roles)) {
            return response()->json([]);
        }

        $usuarios = Usuario::where('habilitado', 1)
            ->whereHas('roles', fn ($r) => $r->whereIn('name', $roles))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($x) use ($q) {
                    $x->where('nombre_completo', 'like', "%{$q}%")
                        ->orWhere('nombre_usuario', 'like', "%{$q}%")
                        ->orWhere('ci', 'like', "%{$q}%");
                });
            })
            ->orderBy('nombre_completo')
            ->limit(20)
            ->get(['id', 'ci', 'nombre_completo'])
            ->map(fn ($u) => [
                'id' => $u->id,
                'texto' => $u->nombre_completo,
                'extra' => $u->ci ? "CI: {$u->ci}" : '',
            ]);

        return response()->json($usuarios);
    }

    public function datosIniciales(): JsonResponse
    {
        $this->authorizeAction('ver');
        $clinicas = Clinica::query()->orderBy('especialidad');
        if (AccesoClinico::esEstudiante(request()->user())) {
            $clinicas->whereIn('id', AccesoClinico::clinicas(request()->user()));
        }

        return response()->json([
            'clinicas' => $clinicas->get(['id', 'especialidad', 'modulo'])
                ->map(fn ($c) => ['id' => $c->id, 'texto' => "{$c->especialidad} ({$c->modulo})"]),
        ]);
    }
}
