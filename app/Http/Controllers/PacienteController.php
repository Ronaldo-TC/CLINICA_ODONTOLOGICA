<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HasCrudAjax;
use App\Http\Resources\PacienteResource;
use App\Models\HistoriaClinica;
use App\Models\Paciente;
use App\Services\AccesoClinico;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PacienteController extends Controller
{
    use HasCrudAjax;

    /* ============================================================
       CONFIGURACIÓN DEL TRAIT
       ============================================================ */
    protected string $modelClass = Paciente::class;

    protected string $viewPrefix = 'pacientes';

    protected string $resourceName = 'Paciente';

    protected string $pluralName = 'Pacientes';

    protected string $permissionPrefix = 'pacientes';

    protected int $perPage = 15;

    /* ============================================================
       QUERIES
       ============================================================ */

    protected function buildIndexQuery(Request $request): Builder
    {
        return AccesoClinico::pacientes(Paciente::query(), $request->user())
            ->addSelect([
                'ultima_historia_id' => AccesoClinico::historias(HistoriaClinica::query(), $request->user())
                    ->select('id')
                    ->whereColumn('paciente_id', 'pacientes.id')
                    ->orderByDesc('id')
                    ->limit(1),
            ])
            ->withCount([
                'admisiones' => fn (Builder $query) => AccesoClinico::admisiones($query, $request->user()),
                'historiasClinicas' => fn (Builder $query) => AccesoClinico::historias($query, $request->user()),
            ])
            ->with([
                'ultimaSolicitudRadiologicaDirecta.recibos:id,solicitud_radiologica_id,cancelado,habilitada',
                'ultimaSolicitudRadiologicaDirecta.estudio:id,solicitud_radiologica_id,estado',
                'ultimaSolicitudRadiologicaDirecta.estudio.archivos:id,radiologia_id',
            ])
            ->orderByDesc('id');
    }

    protected function findOrFail(int|string $id): Model
    {
        return $this->buildIndexQuery(request())->findOrFail($id);
    }

    protected function buildTablaQuery(Request $request)
    {
        $q = $this->buildIndexQuery($request);

        if ($buscar = trim((string) $request->input('buscar'))) {
            $q->where(function ($x) use ($buscar) {
                $x->where('ci', 'like', "%{$buscar}%")
                    ->orWhere('nombre', 'like', "%{$buscar}%")
                    ->orWhere('apellido_paterno', 'like', "%{$buscar}%")
                    ->orWhere('apellido_materno', 'like', "%{$buscar}%");
            });
        }

        if ($genero = $request->input('genero')) {
            $q->where('genero', $genero);
        }

        if ($desde = $request->input('desde')) {
            $q->whereDate('pacientes.created_at', '>=', $desde);
        }

        if ($hasta = $request->input('hasta')) {
            $q->whereDate('pacientes.created_at', '<=', $hasta);
        }

        return $q;
    }

    /* ============================================================
       DATOS EXTRA PARA VISTAS
       ============================================================ */

    protected function extraIndexData(Request $request): array
    {
        return [
            'generos' => AccesoClinico::pacientes(Paciente::query(), $request->user())
                ->select('genero')
                ->whereNotNull('genero')
                ->distinct()
                ->orderBy('genero')
                ->pluck('genero'),
        ];
    }

    protected function extraDatosData($model): array
    {
        return [];
    }

    /* ============================================================
       VALIDACIÓN
       ============================================================ */

    protected function validationRules(?int $id): array
    {
        $required = $id === null || request()->boolean('restaurar')
            ? ['required']
            : ['sometimes', 'required'];

        return [
            'ci' => [
                ...$required,
                'string',
                'max:50',
                Rule::unique('pacientes', 'ci')->ignore($id),
            ],
            'nombre' => ['required', 'string', 'max:100'],
            'apellido_paterno' => ['nullable', 'string', 'max:100'],
            'apellido_materno' => ['nullable', 'string', 'max:100'],
            'genero' => ['nullable', 'string', 'max:50'],
            'fecha_nacimiento' => [...$required, 'date', 'before:today'],
            'telefono' => [...$required, 'string', 'max:30'],
            'estado_civil' => ['nullable', 'string', 'max:200'],
            'escuela' => ['nullable', 'string', 'max:200'],
            'ocupacion' => ['nullable', 'string', 'max:200'],
            'direccion' => [...$required, 'string', 'max:200'],
            'emergencia' => [...$required, 'string', 'max:200'],
            'telefono_emergencia' => [...$required, 'string', 'max:30'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'ci.unique' => 'Ya existe un paciente con esa cédula.',
            'ci.required' => 'La cédula de identidad es obligatoria.',
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.max' => 'El nombre no puede exceder 100 caracteres.',
            'fecha_nacimiento.required' => 'La fecha de nacimiento es obligatoria.',
            'fecha_nacimiento.date' => 'La fecha de nacimiento no es válida.',
            'fecha_nacimiento.before' => 'La fecha de nacimiento debe ser anterior a hoy.',
            'telefono.required' => 'El teléfono es obligatorio.',
            'direccion.required' => 'La dirección es obligatoria.',
            'emergencia.required' => 'El contacto de emergencia es obligatorio.',
            'telefono_emergencia.required' => 'El teléfono de emergencia es obligatorio.',
        ];
    }

    /** @return array{ci: string} */
    protected function restorationLookup(Request $request): array
    {
        $data = $request->validate([
            'ci' => ['required', 'string', 'max:50'],
        ], [
            'ci.required' => 'Ingresa la cédula para comprobarla.',
        ]);

        return ['ci' => trim($data['ci'])];
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeAction('crear');

        try {
            return DB::transaction(function () use ($request): JsonResponse {
                $ci = trim((string) $request->input('ci'));
                $request->merge(['ci' => $ci]);
                $paciente = $ci !== ''
                    ? Paciente::onlyTrashed()->where('ci', $ci)->lockForUpdate()->first()
                    : null;

                if ($paciente && ! $request->boolean('restaurar')) {
                    return response()->json([
                        'success' => false,
                        'requires_restore' => true,
                        'message' => 'Este CI ya existe pero está eliminado. ¿Quieres restaurarlo?',
                    ], 409);
                }

                $data = $this->validateRequest($request, $paciente?->id);

                if ($paciente) {
                    $data = $this->beforeUpdate($paciente, $data);
                    $paciente->restore();
                    $paciente->update($data);
                    $this->afterUpdate($paciente);

                    return response()->json([
                        'success' => true,
                        'restored' => true,
                        'message' => 'Paciente restaurado y actualizado correctamente.',
                        'id' => $paciente->id,
                        'registro' => $paciente->fresh(),
                    ]);
                }

                $data = $this->beforeStore($data);
                $paciente = Paciente::query()->create($data);
                $this->afterStore($paciente);

                return response()->json([
                    'success' => true,
                    'message' => 'Paciente creado correctamente.',
                    'id' => $paciente->id,
                    'registro' => $paciente->fresh(),
                ], 201);
            }, 3);
        } catch (ValidationException $exception) {
            return $this->errorValidacion($exception);
        } catch (\Throwable $exception) {
            report($exception);

            return $this->errorServidor($exception);
        }
    }

    /* ============================================================
       HOOKS
       ============================================================ */

    private function normalizarStrings(array $data): array
    {
        if (isset($data['ci'])) {
            $data['ci'] = trim((string) $data['ci']);
        }

        foreach (['ci', 'apellido_paterno', 'apellido_materno', 'genero'] as $col) {
            if (array_key_exists($col, $data) && $data[$col] === null) {
                $data[$col] = '';
            }
        }

        return $data;
    }

    protected function beforeStore(array $data): array
    {
        return $this->normalizarStrings($data);
    }

    protected function beforeUpdate($model, array $data): array
    {
        return $this->normalizarStrings($data);
    }

    public function indexApi(Request $request): JsonResponse
    {
        $this->autorizarApi($request, 'pacientes.ver');

        $buscar = trim((string) $request->input('buscar'));

        $paginador = AccesoClinico::pacientes(Paciente::query(), $request->user())
            ->when($buscar !== '', function ($q) use ($buscar) {
                $q->where(function ($x) use ($buscar) {
                    $x->where('nombre', 'like', "%{$buscar}%")
                        ->orWhere('apellido_paterno', 'like', "%{$buscar}%")
                        ->orWhere('apellido_materno', 'like', "%{$buscar}%")
                        ->orWhere('ci', 'like', "%{$buscar}%");
                });
            })
            ->orderBy('nombre')
            ->paginate($this->porPaginaApi($request));

        return response()->json([
            'success' => true,
            'data' => PacienteResource::collection($paginador->items()),
            'paginacion' => $this->paginacionApi($paginador),
        ]);
    }

    public function showApi(Request $request, int $id): JsonResponse
    {
        $this->autorizarApi($request, 'pacientes.ver');

        $paciente = $this->buildIndexQuery($request)->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => array_merge(
                (new PacienteResource($paciente))->toArray($request),
                [
                    'total_admisiones' => $paciente->admisiones_count,
                    'total_historias' => $paciente->historias_clinicas_count,
                ]
            ),
        ]);
    }
}
