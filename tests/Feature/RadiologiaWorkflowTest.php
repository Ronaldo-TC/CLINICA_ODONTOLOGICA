<?php

namespace Tests\Feature;

use App\Models\Paciente;
use App\Models\SolicitudRadiologica;
use App\Models\Usuario;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\CreatesClinicalCase;
use Tests\TestCase;

class RadiologiaWorkflowTest extends TestCase
{
    use CreatesClinicalCase;
    use DatabaseTransactions;

    public function test_radiology_study_number_increments_each_day_and_restarts_the_next_day(): void
    {
        $this->travelTo(CarbonImmutable::parse('2035-06-15 09:00:00'));
        $case = $this->clinicalCase();
        $cashier = $this->clinicalUser('cajas');
        $this->permitir($cashier, 'cajas.crear');

        $numbers = [];
        foreach (['Primera radiografía', 'Segunda radiografía'] as $description) {
            $this->actingAs($case['teacher'])->post(route('historias.solicitudes-radiologicas.store', $case['history']), [
                'descripcion' => $description,
            ])->assertRedirect();
            $request = SolicitudRadiologica::query()->latest('id')->firstOrFail();
            $this->actingAs($cashier)->post(route('cajas.solicitudes-radiologicas.pago', $request), [
                'costo_autorizado' => 50,
                'monto' => 50,
                'tipo_pago' => 'Efectivo',
            ])->assertRedirect();
            $numbers[] = $request->fresh()->numero_estudio_diario;
        }

        $this->assertSame([1, 2], $numbers);

        $this->travelTo(CarbonImmutable::parse('2035-06-16 09:00:00'));
        $this->actingAs($case['teacher'])->post(route('historias.solicitudes-radiologicas.store', $case['history']), [
            'descripcion' => 'Radiografía del día siguiente',
        ])->assertRedirect();
        $nextDayRequest = SolicitudRadiologica::query()->latest('id')->firstOrFail();
        $this->actingAs($cashier)->post(route('cajas.solicitudes-radiologicas.pago', $nextDayRequest), [
            'costo_autorizado' => 50,
            'monto' => 50,
            'tipo_pago' => 'Efectivo',
        ])->assertRedirect();

        $nextDayRequest = $nextDayRequest->fresh();
        $this->assertSame(1, $nextDayRequest->numero_estudio_diario);
        $this->assertSame('2035-06-16', $nextDayRequest->fecha_numero_estudio->toDateString());
    }

    public function test_student_request_requires_teacher_approval_and_can_be_corrected_after_observation(): void
    {
        $case = $this->clinicalCase();
        $this->permitir($case['student'], 'historias.ver');
        $this->permitir($case['teacher'], 'historias.ver');

        $this->actingAs($case['student'])->get(route('estudiante.historia', $case['history']))
            ->assertOk()
            ->assertSee('Agregar estudio al plan')
            ->assertSee(route('historias.solicitudes-radiologicas.store', $case['history']), false);

        $this->actingAs($case['student'])->post(route('historias.solicitudes-radiologicas.store', $case['history']), [
            'descripcion' => 'Radiografía periapical pieza 16',
        ])->assertRedirect();

        $request = SolicitudRadiologica::query()->where('solicitante_id', $case['student']->id)->latest('id')->firstOrFail();
        $this->assertSame(SolicitudRadiologica::PENDIENTE, $request->estado);
        $this->assertNull($request->costo_autorizado);

        $this->actingAs($case['teacher'])->get(route('historias.show', $case['history']))
            ->assertOk()
            ->assertSee($request->descripcion)
            ->assertSee('Autorizar');

        $cashier = $this->clinicalUser('cajas');
        $this->permitir($cashier, 'cajas.ver');
        $this->actingAs($cashier)->get(route('cajas.index'))
            ->assertOk()
            ->assertDontSee($request->descripcion);

        $this->actingAs($case['teacher'])->post(route('solicitudes-radiologicas.revisar', $request), [
            'accion' => 'observar',
            'observacion' => 'Indicar la pieza y proyección requeridas.',
        ])->assertRedirect();
        $this->assertSame(SolicitudRadiologica::OBSERVADA, $request->fresh()->estado);

        $this->actingAs($case['student'])->post(route('solicitudes-radiologicas.reenviar', $request), [
            'descripcion' => 'Radiografía periapical pieza 16, proyección distal',
        ])->assertRedirect();
        $this->assertSame(SolicitudRadiologica::PENDIENTE, $request->fresh()->estado);
        $this->assertSame('Radiografía periapical pieza 16, proyección distal', $request->fresh()->descripcion);

        $this->actingAs($case['teacher'])->post(route('solicitudes-radiologicas.revisar', $request), [
            'accion' => 'autorizar',
            'costo_autorizado' => 100,
        ])->assertRedirect();
        $this->assertSame(SolicitudRadiologica::AUTORIZADA, $request->fresh()->estado);
        $this->assertNull($request->fresh()->costo_autorizado);

        $this->actingAs($cashier)->get(route('cajas.index'))
            ->assertOk()
            ->assertSee($request->descripcion);
    }

    public function test_history_modal_supports_ajax_request_and_teacher_authorization_before_cash(): void
    {
        $case = $this->clinicalCase();
        $this->permitir($case['student'], 'historias.ver');
        $this->permitir($case['teacher'], 'historias.ver');

        $studentModal = $this->actingAs($case['student'])->getJson(route('historias.seguimiento', [
            'historia' => $case['history'],
            'seccion' => 'radiologia',
        ]))->assertOk()->assertJsonPath('success', true);
        $this->assertStringContainsString('Enviar al docente', $studentModal->json('html'));
        $this->assertStringContainsString('no aparecerá en Caja', $studentModal->json('html'));

        $this->postJson(route('historias.solicitudes-radiologicas.store', $case['history']), [
            'descripcion' => 'Radiografía <script>alert(1)</script>',
        ])->assertOk()->assertJsonPath('success', true);
        $request = SolicitudRadiologica::query()->where('solicitante_id', $case['student']->id)->latest('id')->firstOrFail();
        $this->assertSame(SolicitudRadiologica::PENDIENTE, $request->estado);

        $teacherModal = $this->actingAs($case['teacher'])->getJson(route('historias.seguimiento', [
            'historia' => $case['history'],
            'seccion' => 'radiologia',
        ]))->assertOk();
        $this->assertStringContainsString('Radiografía &lt;script&gt;alert(1)&lt;/script&gt;', $teacherModal->json('html'));
        $this->assertStringNotContainsString('<script>alert(1)</script>', $teacherModal->json('html'));
        $this->assertStringContainsString('Autorizar para Radiografía RX', $teacherModal->json('html'));
        $this->assertStringContainsString(route('solicitudes-radiologicas.revisar', $request), $teacherModal->json('html'));

        $this->postJson(route('solicitudes-radiologicas.revisar', $request), [
            'accion' => 'autorizar',
        ])->assertOk()->assertJsonPath('success', true);
        $this->assertDatabaseHas('solicitudes_radiologicas', [
            'id' => $request->id,
            'estado' => SolicitudRadiologica::AUTORIZADA,
            'costo_autorizado' => null,
            'revisado_por' => $case['teacher']->id,
        ]);

        $studentModal = $this->actingAs($case['student'])->getJson(route('historias.seguimiento', [
            'historia' => $case['history'],
            'seccion' => 'radiologia',
        ]))->assertOk();
        $this->assertStringContainsString('Autorizada para Caja', $studentModal->json('html'));
        $this->assertStringNotContainsString('name="costo_autorizado"', $teacherModal->json('html'));
        $this->assertStringContainsString('Autorizada y disponible en Caja', $studentModal->json('html'));
    }

    public function test_responsible_teacher_can_start_request_and_radiology_requires_full_payment(): void
    {
        $case = $this->clinicalCase();
        $this->permitir($case['teacher'], 'radiologias.crear');
        $this->permitir($case['teacher'], 'radiologias.ver');

        $this->actingAs($case['teacher'])->post(route('historias.solicitudes-radiologicas.store', $case['history']), [
            'descripcion' => 'Radiografía panorámica',
        ])->assertRedirect();

        $request = SolicitudRadiologica::query()->where('solicitante_id', $case['teacher']->id)->latest('id')->firstOrFail();
        $this->assertSame(SolicitudRadiologica::AUTORIZADA, $request->estado);

        $cashier = $this->clinicalUser('cajas');
        $this->permitir($cashier, 'cajas.crear');
        $this->actingAs($cashier)->post(route('cajas.solicitudes-radiologicas.pago', $request), [
            'costo_autorizado' => 100,
            'monto' => 60,
            'tipo_pago' => 'Efectivo',
        ])->assertRedirect()->assertSessionMissing('factura_registrada');
        $request = $request->fresh();
        $this->assertSame('parcial', $request->resumenPago()['estado']);
        $this->assertNotNull($request->numero_estudio_diario);
        $this->assertTrue($request->fecha_numero_estudio->isToday());
        $numeroEstudio = $request->numero_estudio_diario;

        $radiology = $this->clinicalUser('radiologia');
        $this->permitir($radiology, 'radiologias.gestionar');
        $this->actingAs($radiology)->post(route('radiologia.solicitudes.realizar', $request))
            ->assertSessionHasErrors('solicitud');
        $this->assertDatabaseMissing('radiologias', ['solicitud_radiologica_id' => $request->id]);

        $this->actingAs($cashier)->post(route('cajas.solicitudes-radiologicas.pago', $request), [
            'monto' => 41,
            'tipo_pago' => 'Efectivo',
        ])->assertSessionHasErrors('monto');
        $this->assertSame('parcial', $request->fresh()->resumenPago()['estado']);

        $response = $this->actingAs($cashier)->post(route('cajas.solicitudes-radiologicas.pago', $request), [
            'monto' => 40,
            'tipo_pago' => 'Transferencia',
        ])->assertRedirect();
        $this->assertSame('pagado', $request->fresh()->resumenPago()['estado']);
        $this->assertSame($numeroEstudio, $request->fresh()->numero_estudio_diario);
        $recibos = $request->recibos()->orderBy('id')->get();
        $this->assertCount(2, $recibos);
        $this->assertSame((int) $recibos[0]->recibo + 1, (int) $recibos[1]->recibo);
        $response->assertSessionHas('factura_registrada', fn (array $factura): bool => $factura === [
            'numero' => $recibos[1]->recibo,
            'url' => route('cajas.recibo', $recibos[1]),
        ]);
        $this->get(route('cajas.recibo', $recibos[1]))
            ->assertOk()
            ->assertSee('FICHA RX N.º '.$numeroEstudio);

        $this->actingAs($radiology)->post(route('radiologia.solicitudes.realizar', $request))
            ->assertRedirect();
        $this->assertDatabaseHas('radiologias', [
            'solicitud_radiologica_id' => $request->id,
            'paciente_id' => $case['history']->paciente_id,
            'clinica_id' => $case['clinic']->id,
        ]);
    }

    public function test_student_cannot_create_request_for_another_students_history(): void
    {
        $case = $this->clinicalCase();
        $otherStudent = $this->clinicalUser('estudiante');

        $this->actingAs($otherStudent)->post(route('historias.solicitudes-radiologicas.store', $case['history']), [
            'descripcion' => 'Radiografía solicitada sin asignación',
        ])->assertNotFound();
        $this->assertDatabaseMissing('solicitudes_radiologicas', [
            'solicitante_id' => $otherStudent->id,
            'descripcion' => 'Radiografía solicitada sin asignación',
        ]);
    }

    public function test_admission_request_goes_to_cash_to_set_cost_and_requires_full_payment_before_radiology(): void
    {
        Storage::fake('local');
        $case = $this->clinicalCase();
        $admission = $this->clinicalUser('admision');

        $this->actingAs($admission)->get(route('pacientes.index'))
            ->assertOk()
            ->assertSee('Solicitar radiología')
            ->assertSee('data-action="solicitar-radiologia"', false)
            ->assertSee('Enviar a Caja');

        $this->post(route('pacientes.solicitudes-radiologicas.store', $case['admission']->paciente_id), [
            'descripcion' => 'Radiografía periapical pieza 16',
        ])->assertRedirect();

        $solicitud = SolicitudRadiologica::query()->where('solicitante_id', $admission->id)->latest('id')->firstOrFail();
        $this->assertDatabaseHas('solicitudes_radiologicas', [
            'id' => $solicitud->id,
            'historia_clinica_id' => null,
            'paciente_id' => $case['admission']->paciente_id,
            'solicitante_id' => $admission->id,
            'estado' => SolicitudRadiologica::AUTORIZADA,
            'costo_autorizado' => null,
            'revisado_por' => null,
        ]);
        $this->get(route('pacientes.index'))
            ->assertOk()
            ->assertSee('Solicitud realizada · pendiente de Caja')
            ->assertSee('btn-danger', false);

        $cashier = $this->clinicalUser('cajas');
        $this->permitir($cashier, 'cajas.crear');
        $this->actingAs($cashier)->get(route('cajas.index'))
            ->assertOk()
            ->assertSee('Radiografía periapical pieza 16')
            ->assertSee('Por definir en Caja')
            ->assertSee('Definir costo');
        $this->post(route('cajas.solicitudes-radiologicas.pago', $solicitud), [
            'costo_autorizado' => 100,
            'monto' => 60,
            'tipo_pago' => 'Efectivo',
        ])->assertRedirect();
        $this->assertDatabaseHas('solicitudes_radiologicas', ['id' => $solicitud->id, 'costo_autorizado' => 100]);
        $this->assertSame('parcial', $solicitud->fresh()->resumenPago()['estado']);

        $radiology = $this->clinicalUser('radiologia');
        $this->permitir($radiology, 'radiologias.gestionar');
        $this->actingAs($radiology)->post(route('radiologia.solicitudes.realizar', $solicitud))
            ->assertSessionHasErrors('solicitud');
        $this->assertDatabaseMissing('radiologias', ['solicitud_radiologica_id' => $solicitud->id]);

        $this->actingAs($cashier)->post(route('cajas.solicitudes-radiologicas.pago', $solicitud), [
            'monto' => 40,
            'tipo_pago' => 'Efectivo',
        ])->assertRedirect();
        $this->assertSame('pagado', $solicitud->fresh()->resumenPago()['estado']);
        $this->actingAs($radiology)->post(route('radiologia.solicitudes.realizar', $solicitud))->assertRedirect();
        $estudio = $solicitud->estudio()->firstOrFail();
        $archivo = UploadedFile::fake()->createWithContent('resultado.dcm', str_repeat(chr(0), 128).'DICM'.'resultado');
        $this->post(route('radiologia.archivos.store', $estudio), ['archivos' => [$archivo]])->assertRedirect();

        $this->actingAs($admission)->get(route('pacientes.index'))
            ->assertOk()
            ->assertSee('Estudio radiológico disponible')
            ->assertSee('patients-admission-ready', false);
        $this->assertDatabaseHas('notificaciones', [
            'usuario_id' => $admission->id,
            'tipo' => 'radiografia_nueva',
        ]);
    }

    public function test_direct_patient_request_does_not_require_an_accessible_history(): void
    {
        $paciente = Paciente::create([
            'ci' => 'RAD-SIN-HISTORIA',
            'nombre' => 'Paciente',
            'apellido_paterno' => 'Sin Historia',
        ]);

        $this->actingAs($this->clinicalUser('admision'))
            ->from(route('pacientes.index'))
            ->post(route('pacientes.solicitudes-radiologicas.store', $paciente), [
                'descripcion' => 'Radiografía panorámica',
            ])
            ->assertRedirect(route('pacientes.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('solicitudes_radiologicas', [
            'paciente_id' => $paciente->id,
            'historia_clinica_id' => null,
            'docente_id' => null,
            'estado' => SolicitudRadiologica::AUTORIZADA,
        ]);
    }

    public function test_students_cannot_create_direct_patient_requests(): void
    {
        $case = $this->clinicalCase();

        $this->actingAs($case['student'])->post(route('pacientes.solicitudes-radiologicas.store', $case['admission']->paciente_id), [
            'descripcion' => 'Radiografía no autorizada',
        ])->assertForbidden();

        $this->assertDatabaseMissing('solicitudes_radiologicas', [
            'solicitante_id' => $case['student']->id,
            'descripcion' => 'Radiografía no autorizada',
        ]);
    }

    public function test_cash_radiology_and_history_screens_show_the_request_at_the_right_stage(): void
    {
        $case = $this->clinicalCase();
        $this->permitir($case['teacher'], 'radiologias.crear');
        $this->permitir($case['teacher'], 'radiologias.ver');
        $this->actingAs($case['teacher'])->post(route('historias.solicitudes-radiologicas.store', $case['history']), [
            'descripcion' => 'Radiografía bitewing pieza 26',
        ])->assertRedirect();
        $request = SolicitudRadiologica::query()->where('solicitante_id', $case['teacher']->id)->latest('id')->firstOrFail();

        $cashier = $this->clinicalUser('cajas');
        $this->permitir($cashier, 'cajas.ver');
        $this->permitir($cashier, 'cajas.crear');
        $this->actingAs($cashier)->get(route('cajas.index'))
            ->assertOk()
            ->assertSee('Radiografía bitewing pieza 26')
            ->assertSee('Buscar por paciente, CI, estudiante o ficha');
        $this->actingAs($cashier)->post(route('cajas.solicitudes-radiologicas.pago', $request), [
            'costo_autorizado' => 80,
            'monto' => 80,
            'tipo_pago' => 'Efectivo',
        ])->assertRedirect();

        $radiology = $this->clinicalUser('radiologia');
        $this->permitir($radiology, 'radiologias.ver');
        $this->permitir($radiology, 'radiologias.gestionar');
        $this->actingAs($radiology)->get(route('radiologia.index'))
            ->assertOk()
            ->assertSee('Radiografía bitewing pieza 26')
            ->assertSee('Registrar estudio y cargar imágenes');
        $this->actingAs($radiology)->post(route('radiologia.solicitudes.realizar', $request))
            ->assertRedirect();

        $this->permitir($case['student'], 'historias.ver');
        $this->permitir($case['student'], 'radiologias.ver');
        $this->actingAs($case['student'])->get(route('historias.show', $case['history']))
            ->assertOk()
            ->assertSee('Radiografía bitewing pieza 26')
            ->assertSee('Consultar estudio e imágenes');

        $otherClinicCase = $this->clinicalCase();
        $otherClinicCase['admission']->update(['paciente_id' => $case['history']->paciente_id]);
        $otherClinicCase['history']->update(['paciente_id' => $case['history']->paciente_id]);
        $this->permitir($otherClinicCase['student'], 'historias.ver');
        $this->permitir($otherClinicCase['student'], 'radiologias.ver');
        $this->actingAs($otherClinicCase['student'])->get(route('historias.show', $otherClinicCase['history']))
            ->assertOk()
            ->assertSee('Resultados radiológicos de este paciente')
            ->assertSee('Radiografía bitewing pieza 26');
    }

    private function permitir(Usuario $usuario, string $permiso): void
    {
        DB::table('permissions')->insertOrIgnore([
            'name' => $permiso,
            'descripcion' => $permiso,
            'guard_name' => 'web',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $permission = Permission::query()->where('name', $permiso)->where('guard_name', 'web')->firstOrFail();
        $usuario->givePermissionTo($permission);
    }
}
