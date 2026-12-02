<?php

namespace Tests\Feature;

use App\Models\Paciente;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\CreatesClinicalCase;
use Tests\TestCase;

class PacientesContactoTest extends TestCase
{
    use CreatesClinicalCase, DatabaseTransactions;

    private const CONTACTO = [
        'telefono' => '+591 070000001',
        'estado_civil' => 'Soltero',
        'escuela' => 'Escuela de prueba',
        'ocupacion' => 'Estudiante',
        'direccion' => 'El Alto',
        'emergencia' => 'Familiar responsable',
    ];

    private const DATOS_REQUERIDOS = [
        'ci' => 'CI-PACIENTE-001',
        'nombre' => 'Paciente contacto',
        'fecha_nacimiento' => '1990-01-01',
    ];

    public function test_puede_registrar_consultar_y_editar_los_datos_de_contacto_del_paciente(): void
    {
        $this->actingAs($this->clinicalUser('admin'));
        $respuesta = $this->postJson(route('pacientes.store'), [
            ...self::DATOS_REQUERIDOS,
            ...self::CONTACTO,
            'telefono_emergencia' => '007000002',
        ])->assertCreated();
        $id = $respuesta->json('id');

        $consulta = $this->getJson(route('pacientes.datos', $id))->assertOk();
        foreach (self::CONTACTO as $campo => $valor) {
            $consulta->assertJsonPath('registro.'.$campo, $valor);
        }
        $consulta->assertJsonMissingPath('registro.telefono_emergencia');
        $this->assertDatabaseHas('pacientes', ['id' => $id, ...self::CONTACTO]);
        $this->assertDatabaseHas('pacientes', ['id' => $id, 'telefono_emergencia' => null]);

        $this->putJson(route('pacientes.update', $id), ['nombre' => self::DATOS_REQUERIDOS['nombre'], 'telefono' => '007000003', 'direccion' => 'La Paz'])
            ->assertOk();
        $this->assertDatabaseHas('pacientes', ['id' => $id, 'telefono' => '007000003', 'direccion' => 'La Paz', 'emergencia' => self::CONTACTO['emergencia'], 'telefono_emergencia' => null]);
    }

    public function test_el_registro_rechaza_campos_obligatorios_vacios_y_no_crea_pacientes_invalidos(): void
    {
        $this->actingAs($this->clinicalUser('admin'));
        $cantidad = Paciente::count();
        $camposRequeridos = ['ci', 'nombre', 'fecha_nacimiento', 'telefono', 'direccion', 'emergencia'];

        $this->postJson(route('pacientes.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($camposRequeridos);
        $this->assertSame($cantidad, Paciente::count());

        $invalidos = array_map(fn (string $campo): string => str_repeat('x', str_starts_with($campo, 'telefono') ? 31 : 201), Paciente::CAMPOS_CONTACTO);
        $this->postJson(route('pacientes.store'), [...self::DATOS_REQUERIDOS, ...array_combine(Paciente::CAMPOS_CONTACTO, $invalidos)])
            ->assertUnprocessable()->assertJsonValidationErrors(Paciente::CAMPOS_CONTACTO);
        $this->assertSame($cantidad, Paciente::count());
    }

    public function test_un_ci_eliminado_requiere_confirmacion_y_restaura_el_mismo_paciente_con_su_historial(): void
    {
        $caso = $this->clinicalCase();
        $paciente = $caso['admission']->paciente;
        $payload = [
            ...self::DATOS_REQUERIDOS,
            ...self::CONTACTO,
            'ci' => 'CI-PACIENTE-RESTAURAR',
            'nombre' => 'Paciente restaurado',
        ];
        $paciente->update($payload);
        $this->actingAs($this->clinicalUser('admin'));

        $this->deleteJson(route('pacientes.destroy', $paciente))
            ->assertOk()
            ->assertJsonPath('message', 'Paciente eliminado correctamente.');

        $this->assertSoftDeleted('pacientes', ['id' => $paciente->id]);
        $this->assertDatabaseHas('admisiones', [
            'id' => $caso['admission']->id,
            'paciente_id' => $paciente->id,
        ]);

        $this->postJson(route('pacientes.store'), $payload)
            ->assertConflict()
            ->assertJsonPath('requires_restore', true)
            ->assertJsonPath('message', 'Este CI ya existe pero está eliminado. ¿Quieres restaurarlo?');

        $this->postJson(route('pacientes.store'), [...$payload, 'restaurar' => true])
            ->assertOk()
            ->assertJsonPath('restored', true)
            ->assertJsonPath('id', $paciente->id);

        $restaurado = Paciente::query()->findOrFail($paciente->id);
        $this->assertSame('Paciente restaurado', $restaurado->nombre);
        $this->assertSame(1, Paciente::withTrashed()->where('ci', $payload['ci'])->count());
        $this->assertDatabaseHas('admisiones', [
            'id' => $caso['admission']->id,
            'paciente_id' => $restaurado->id,
        ]);
    }

    public function test_un_ci_activo_no_puede_crear_un_segundo_paciente(): void
    {
        $this->actingAs($this->clinicalUser('admin'));
        $paciente = Paciente::query()->create([
            'ci' => 'CI-PACIENTE-DUPLICADO',
            'nombre' => 'Paciente original',
        ]);

        $this->postJson(route('pacientes.store'), [
            ...self::DATOS_REQUERIDOS,
            ...self::CONTACTO,
            'ci' => $paciente->ci,
        ])->assertUnprocessable()->assertJsonValidationErrors('ci');

        $this->assertSame(1, Paciente::withTrashed()->where('ci', $paciente->ci)->count());
    }

    public function test_detecta_y_restaura_un_paciente_solo_con_el_ci_conservando_su_historial(): void
    {
        $caso = $this->clinicalCase();
        $paciente = $caso['admission']->paciente;
        $paciente->delete();
        $this->actingAs($this->clinicalUser('admin'));

        $this->postJson(route('pacientes.verificar-restauracion'), ['ci' => $paciente->ci])
            ->assertOk()
            ->assertJsonPath('status', 'deleted');

        $this->postJson(route('pacientes.restaurar'), ['ci' => $paciente->ci])
            ->assertOk()
            ->assertJsonPath('restored', true)
            ->assertJsonPath('id', $paciente->id);

        $this->assertDatabaseHas('pacientes', ['id' => $paciente->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('admisiones', [
            'id' => $caso['admission']->id,
            'paciente_id' => $paciente->id,
        ]);
    }

    public function test_los_campos_se_registran_en_pacientes_y_no_se_muestran_al_crear_admisiones(): void
    {
        $this->actingAs($this->clinicalUser('admin'));
        $pacientes = $this->get(route('pacientes.index'))->assertOk();
        $creacion = $this->get(route('admisiones.create'))->assertOk();
        $creacion3d = $this->get(route('admisiones.create-3d'))->assertOk();
        $pacientes->assertDontSee('name="telefono_emergencia"', false);
        $creacion->assertDontSee('name="telefono_emergencia"', false);
        $creacion3d->assertDontSee('name="telefono_emergencia"', false);
        foreach (Paciente::CAMPOS_CONTACTO as $campo) {
            if ($campo === 'escuela') {
                $pacientes->assertDontSee('name="'.$campo.'"', false);
            } else {
                $pacientes->assertSee('name="'.$campo.'"', false);
            }
            $creacion->assertDontSee('name="'.$campo.'"', false);
            $creacion3d->assertDontSee('name="'.$campo.'"', false);
        }
        foreach (['ci', 'nombre', 'fecha_nacimiento', 'telefono', 'direccion', 'emergencia'] as $campo) {
            $pacientes->assertSee('name="'.$campo.'" required', false);
        }
    }

    public function test_una_nueva_admision_toma_el_contacto_del_paciente_y_conserva_su_copia_historica(): void
    {
        $caso = $this->clinicalCase();
        $paciente = $caso['admission']->paciente;
        $paciente->update(self::CONTACTO);
        $this->actingAs($this->clinicalUser('admin'));
        $respuesta = $this->postJson(route('admisiones.store'), [
            'paciente_id' => $paciente->id,
            'gpe' => 'Bueno',
            'telefono_emergencia' => '007000002',
        ])->assertCreated();
        $id = $respuesta->json('id');
        $this->assertDatabaseHas('admisiones', ['id' => $id, ...self::CONTACTO]);
        $this->assertDatabaseHas('admisiones', ['id' => $id, 'telefono_emergencia' => null]);

        $this->putJson(route('pacientes.update', $paciente->id), ['nombre' => $paciente->nombre, 'telefono' => '007000004', 'direccion' => 'Cochabamba'])->assertOk();
        $this->assertDatabaseHas('admisiones', ['id' => $id, ...self::CONTACTO]);
        $edicion = $this->get(route('admisiones.edit', $id))->assertOk();
        foreach (array_diff(Paciente::CAMPOS_CONTACTO, ['escuela']) as $campo) {
            $edicion->assertSee('name="'.$campo.'"', false);
        }
        $edicion->assertDontSee('name="telefono_emergencia"', false);
        $this->get(route('admisiones.show', $id))->assertOk()->assertDontSee('Teléfono de emergencia');
        $this->get(route('admisiones.ficha-pdf', $id))->assertOk()->assertDontSee('Teléfono de emergencia');
    }
}
