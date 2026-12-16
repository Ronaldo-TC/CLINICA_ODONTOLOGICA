<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\Insumo;
use App\Models\InsumoSolicitado;
use App\Models\InsumoTratamiento;
use App\Models\SolicitudRadiologica;
use App\Models\TratamientoRealizado;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\CreatesClinicalCase;
use Tests\TestCase;

class PlanClinicoWorkflowTest extends TestCase
{
    use CreatesClinicalCase;
    use DatabaseTransactions;

    public function test_teacher_approves_the_plan_and_cash_charges_treatments_and_radiology_once(): void
    {
        $case = $this->clinicalCase();
        $case['student']->givePermissionTo(['historias.ver', 'solicitudes-insumos.crear', 'radiologias.crear', 'radiologias.ver']);
        $case['teacher']->givePermissionTo(['historias.ver', 'atenciones.autorizar']);

        $tratamiento = TratamientoRealizado::query()->create([
            'historia_clinica_id' => $case['history']->id,
            'tratamiento_id' => $case['treatment']->id,
            'clinica_id' => $case['clinic']->id,
            'pieza_dental' => '16',
            'estado' => 'pendiente',
            'costo_cobrado' => 100,
        ]);
        $radiologia = SolicitudRadiologica::query()->create([
            'historia_clinica_id' => $case['history']->id,
            'paciente_id' => $case['history']->paciente_id,
            'clinica_id' => $case['clinic']->id,
            'solicitante_id' => $case['student']->id,
            'docente_id' => $case['teacher']->id,
            'estado' => SolicitudRadiologica::PENDIENTE,
            'descripcion' => 'Radiografía periapical pieza 16',
        ]);
        $tipo = InsumoTratamiento::query()->create([
            'nombre' => 'Material del plan',
            'descripcion' => 'Material clínico',
            'clinica_id' => $case['clinic']->id,
        ]);
        $insumo = Insumo::query()->create([
            'nombre' => 'Guantes del plan',
            'cantidad_numerica' => 20,
            'cantidad' => 'unidades',
            'stock_minimo' => 2,
            'insumo_tratamiento_id' => $tipo->id,
            'clinica_id' => $case['clinic']->id,
        ]);

        $solicitudId = $this->actingAs($case['student'])->postJson(route('solicitudes-insumos.store'), [
            'clinica_id' => $case['clinic']->id,
            'insumo_tratamiento_id' => $tipo->id,
            'tratamiento_realizado_id' => $tratamiento->id,
            'detalles' => [['insumo_id' => $insumo->id, 'cantidad_solicitada' => 2]],
        ])->assertCreated()->json('id');

        $this->get(route('estudiante.historia', $case['history']))
            ->assertOk()
            ->assertSee('Agregar estudio al plan');
        $this->actingAs($case['teacher'])->get(route('historias.show', $case['history']))
            ->assertOk()
            ->assertSee('Aprobar todo el plan clínico');

        $this->actingAs($case['teacher'])->post(route('historias.aprobar-plan-clinico', $case['history']))
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tratamientos_realizados', [
            'id' => $tratamiento->id,
            'estado' => 'autorizado',
            'autorizado_por' => $case['teacher']->id,
        ]);
        $this->assertDatabaseHas('solicitudes_radiologicas', [
            'id' => $radiologia->id,
            'estado' => SolicitudRadiologica::AUTORIZADA,
            'costo_autorizado' => null,
        ]);
        $this->assertDatabaseHas('insumos_solicitados', [
            'id' => $solicitudId,
            'estado' => InsumoSolicitado::ESTADO_AUTORIZADO,
            'docente_id' => $case['teacher']->id,
        ]);

        $warehouse = $this->clinicalUser('admin');
        $warehouse->givePermissionTo(['solicitudes-insumos.aprobar', 'solicitudes-insumos.entregar']);
        $this->actingAs($warehouse)->postJson(route('solicitudes-insumos.aprobar', $solicitudId))->assertOk();
        $detalle = InsumoSolicitado::findOrFail($solicitudId)->detalles()->firstOrFail();
        $this->postJson(route('solicitudes-insumos.entregar', $solicitudId), [
            'detalles' => [['detalle_id' => $detalle->id, 'cantidad_entregada' => 2]],
        ])->assertUnprocessable()->assertJsonValidationErrors('pago');

        $cashier = $this->clinicalUser('cajas');
        $cashier->givePermissionTo(['cajas.ver', 'cajas.crear']);
        $this->actingAs($cashier)->getJson(route('cajas.buscar-ficha', ['ficha' => $case['admission']->numero_ficha]))
            ->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonFragment(['tipo' => 'tratamiento', 'id' => $tratamiento->id]);

        $this->post(route('cajas.solicitudes-radiologicas.pago', $radiologia), [
            'costo_autorizado' => 60,
            'monto' => 60,
            'tipo_pago' => 'QR',
        ])->assertRedirect();

        $response = $this->postJson(route('cajas.carrito.store'), [
            'ficha' => $case['admission']->numero_ficha,
            'tipo_pago' => 'QR',
            'items' => [
                ['tipo' => 'tratamiento', 'id' => $tratamiento->id],
            ],
        ])->assertOk()->assertJsonPath('registro.cancelado', '100.00');

        $recibo = Caja::query()->findOrFail($response->json('registro.id'));
        $response->assertJsonPath('recibo_url', route('cajas.recibo', $recibo));
        $this->assertSame('plan_clinico', $recibo->tipo);
        $this->assertCount(1, $recibo->detalles);
        $this->assertSame('pagado', $tratamiento->fresh()->resumenPago()['estado']);
        $this->assertSame('pagado', $radiologia->fresh()->resumenPago()['estado']);

        $index = $this->get(route('cajas.index'))
            ->assertOk()
            ->assertSee('Pago conjunto')
            ->assertSee('Pago conjunto')
            ->assertSee(route('cajas.recibo', $recibo), false);

        $this->assertSame(1, substr_count($index->getContent(), 'data-receipt-id="'.$recibo->id.'"'));

        $this->get(route('cajas.recibo', $recibo))
            ->assertOk()
            ->assertSee('Plan clínico consolidado')
            ->assertSee('Pago consolidado del plan clínico')
            ->assertSee($case['treatment']->nombre)
            ->assertDontSee($radiologia->descripcion);

        $this->actingAs($warehouse)->postJson(route('solicitudes-insumos.entregar', $solicitudId), [
            'detalles' => [['detalle_id' => $detalle->id, 'cantidad_entregada' => 2]],
        ])->assertOk();
        $this->assertSame(InsumoSolicitado::ESTADO_ENTREGADO, InsumoSolicitado::findOrFail($solicitudId)->estado);
    }

    public function test_other_teacher_cannot_approve_the_plan(): void
    {
        $case = $this->clinicalCase();
        $otherTeacher = $this->clinicalUser('docente');
        $otherTeacher->givePermissionTo('atenciones.autorizar');

        $this->actingAs($otherTeacher)->post(route('historias.aprobar-plan-clinico', $case['history']))
            ->assertNotFound();
    }

    public function test_responsible_teacher_sees_the_plan_approval_modal_in_the_history_listing(): void
    {
        $case = $this->clinicalCase();
        $case['teacher']->givePermissionTo(['historias.ver', 'atenciones.autorizar']);
        TratamientoRealizado::query()->create([
            'historia_clinica_id' => $case['history']->id,
            'tratamiento_id' => $case['treatment']->id,
            'clinica_id' => $case['clinic']->id,
            'estado' => 'pendiente',
        ]);

        $this->actingAs($case['teacher'])->get(route('historias.index'))
            ->assertOk()
            ->assertSee('Aprobar todo el plan clínico')
            ->assertSee('modalAprobarPlanClinico', false);
    }

    public function test_responsible_teacher_does_not_see_the_plan_approval_button_without_pending_requests(): void
    {
        $case = $this->clinicalCase();
        $case['teacher']->givePermissionTo(['historias.ver', 'atenciones.autorizar']);

        $this->actingAs($case['teacher'])->get(route('historias.index'))
            ->assertOk()
            ->assertDontSee('Aprobar todo el plan clínico');
    }

    public function test_responsible_teacher_can_view_pending_plan_details(): void
    {
        $case = $this->clinicalCase();
        $case['teacher']->givePermissionTo(['historias.ver', 'atenciones.autorizar']);

        $tratamiento = TratamientoRealizado::query()->create([
            'historia_clinica_id' => $case['history']->id,
            'tratamiento_id' => $case['treatment']->id,
            'clinica_id' => $case['clinic']->id,
            'pieza_dental' => '16',
            'estado' => 'pendiente',
        ]);
        $radiologia = SolicitudRadiologica::query()->create([
            'historia_clinica_id' => $case['history']->id,
            'paciente_id' => $case['history']->paciente_id,
            'clinica_id' => $case['clinic']->id,
            'solicitante_id' => $case['student']->id,
            'docente_id' => $case['teacher']->id,
            'estado' => SolicitudRadiologica::PENDIENTE,
            'descripcion' => 'Radiografía periapical pieza 16',
        ]);

        $this->actingAs($case['teacher'])->getJson(route('historias.plan-clinico-pendiente', $case['history']))
            ->assertOk()
            ->assertJsonPath('tratamientos.0.nombre', $case['treatment']->nombre)
            ->assertJsonPath('tratamientos.0.pieza', $tratamiento->pieza_dental)
            ->assertJsonPath('radiologias.0.descripcion', $radiologia->descripcion);
    }
}
