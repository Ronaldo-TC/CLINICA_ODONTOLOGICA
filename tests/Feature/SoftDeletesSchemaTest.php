<?php

namespace Tests\Feature;

use App\Models\Admision;
use App\Models\Archivo;
use App\Models\Caja;
use App\Models\CajaDetalle;
use App\Models\Clinica;
use App\Models\Consentimiento;
use App\Models\Esterilizacion;
use App\Models\EsterilizacionCiclo;
use App\Models\HistoriaClinica;
use App\Models\Insumo;
use App\Models\InsumoEntrega;
use App\Models\InsumoSolicitado;
use App\Models\InsumoTratamiento;
use App\Models\InsumoTratamientoUsado;
use App\Models\MotivoConsulta;
use App\Models\Odontograma;
use App\Models\OdontogramaHallazgo;
use App\Models\Paciente;
use App\Models\Radiologia;
use App\Models\Remision;
use App\Models\SesionAtencion;
use App\Models\SolicitudRadiologica;
use App\Models\Tratamiento;
use App\Models\TratamientoRealizado;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SoftDeletesSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_entidades_auditables_usan_eliminacion_logica(): void
    {
        foreach ($this->auditableModels() as $table => $modelClass) {
            $this->assertTrue(Schema::hasColumn($table, 'deleted_at'), "Falta deleted_at en {$table}.");
            $this->assertContains(SoftDeletes::class, class_uses_recursive($modelClass), "Falta SoftDeletes en {$modelClass}.");
        }
    }

    public function test_las_tablas_tecnicas_y_pivote_no_tienen_eliminacion_logica(): void
    {
        foreach ($this->technicalTables() as $table) {
            $this->assertFalse(Schema::hasColumn($table, 'deleted_at'), "{$table} no requiere deleted_at.");
        }
    }

    public function test_delete_conserva_el_registro_y_lo_oculta_de_las_consultas_normales(): void
    {
        $motivo = MotivoConsulta::query()->create([
            'nombre' => 'Control de eliminacion logica',
            'descripcion' => 'Registro temporal de prueba',
            'habilitado' => true,
        ]);

        $motivo->delete();

        $this->assertSoftDeleted('motivos_consulta', ['id' => $motivo->id]);
        $this->assertNull(MotivoConsulta::query()->find($motivo->id));
        $this->assertNotNull(MotivoConsulta::withTrashed()->find($motivo->id));
    }

    /** @return array<string, class-string> */
    private function auditableModels(): array
    {
        return [
            'clinicas' => Clinica::class,
            'pacientes' => Paciente::class,
            'usuarios' => Usuario::class,
            'motivos_consulta' => MotivoConsulta::class,
            'admisiones' => Admision::class,
            'consentimientos' => Consentimiento::class,
            'remisiones' => Remision::class,
            'historias_clinicas' => HistoriaClinica::class,
            'tratamientos' => Tratamiento::class,
            'insumos_tratamiento' => InsumoTratamiento::class,
            'insumos' => Insumo::class,
            'tratamientos_realizados' => TratamientoRealizado::class,
            'sesiones_atencion' => SesionAtencion::class,
            'cajas' => Caja::class,
            'caja_detalles' => CajaDetalle::class,
            'insumos_solicitados' => InsumoSolicitado::class,
            'insumos_tratamiento_usados' => InsumoTratamientoUsado::class,
            'insumos_entregas' => InsumoEntrega::class,
            'esterilizaciones' => Esterilizacion::class,
            'esterilizacion_ciclos' => EsterilizacionCiclo::class,
            'solicitudes_radiologicas' => SolicitudRadiologica::class,
            'radiologias' => Radiologia::class,
            'archivos' => Archivo::class,
            'odontogramas' => Odontograma::class,
            'odontograma_hallazgos' => OdontogramaHallazgo::class,
        ];
    }

    /** @return array<int, string> */
    private function technicalTables(): array
    {
        return [
            'sesiones',
            'bitacoras',
            'especialidades',
            'autorizaciones',
            'insumo_tratamiento',
            'insumos_solicitados_detalle',
            'cache',
            'cache_locks',
            'personal_access_tokens',
            'permissions',
            'roles',
            'model_has_permissions',
            'model_has_roles',
            'role_has_permissions',
            'notificaciones',
            'reportes',
            'condiciones_odontologicas',
        ];
    }
}
