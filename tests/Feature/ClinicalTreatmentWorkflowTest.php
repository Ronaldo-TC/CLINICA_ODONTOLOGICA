<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Services\FlujoTratamiento;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\CreatesClinicalCase;
use Tests\TestCase;

class ClinicalTreatmentWorkflowTest extends TestCase
{
    use CreatesClinicalCase, DatabaseTransactions;

    public function test_progress_belongs_to_the_history_and_unlocks_treatment_proposals_after_teacher_approval(): void
    {
        $case = $this->clinicalCase(false);
        $flow = app(FlujoTratamiento::class);
        $avance = ['fecha' => today()->toDateString(), 'diagnostico' => 'Diagnóstico clínico', 'accion_clinica' => 'Acción clínica realizada'];
        $this->actingAs($case['student'])->postJson(route('tratamientos-realizados.store'), [
            'historia_clinica_id' => $case['history']->id,
            'tratamiento_id' => $case['treatment']->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('historia_clinica_id');

        $this->post(route('sesiones-atencion.store', $case['history']->id), $avance)->assertRedirect();
        $session = $case['history']->sesionesAtencion()->firstOrFail();
        $this->assertNull($session->tratamiento_realizado_id);
        $this->assertFalse($session->autorizado);

        $this->actingAs($case['teacher'])->post(route('sesiones-atencion.autorizar', $session->id))->assertRedirect();
        $this->assertTrue($session->fresh()->autorizado);

        $proposal = $flow->proponer($case['student'], ['historia_clinica_id' => $case['history']->id, 'tratamiento_id' => $case['treatment']->id, 'sesion_atencion_id' => $session->id, 'pieza_dental' => '16']);
        $this->assertSame(1, $proposal->sesionesAtencion()->count());
        $this->assertSame($proposal->id, $session->fresh()->tratamiento_realizado_id);
        $this->actingAs($case['student'])->post(route('tratamientos-realizados.autorizar', $proposal->id))->assertForbidden();
        $this->actingAs($case['teacher'])->post(route('tratamientos-realizados.autorizar', $proposal->id))->assertRedirect();

        $cash = Caja::create(['tratamiento_id' => $case['treatment']->id, 'clinica_id' => $case['clinic']->id, 'usuario_id' => $case['teacher']->id, 'recibo' => 987654, 'cancelado' => 100, 'costo_total' => 100, 'habilitada' => true, 'monto' => 100, 'ci' => 0, 'descripcion' => '', 'tipo' => '', 'tipo_pago' => 'efectivo', 'paciente_nombre_completo' => 'Paciente', 'grado' => '']);
        $cash->detalles()->create(['tratamiento_realizado_id' => $proposal->id, 'concepto' => 'Tratamiento', 'monto' => 100, 'pagado' => 100]);
        $this->actingAs($case['student'])->post(route('tratamientos-realizados.finalizar', $proposal->id))->assertRedirect();
        $this->assertSame('finalizado', $proposal->fresh()->estado);
        $this->actingAs($case['teacher'])->post(route('tratamientos-realizados.culminar', $proposal->id))->assertRedirect();
        $this->assertSame('culminado', $proposal->fresh()->estado);
    }

    public function test_an_unassigned_teacher_cannot_approve_a_treatment(): void
    {
        $case = $this->clinicalCase();
        $proposal = app(FlujoTratamiento::class)->proponer($case['student'], ['historia_clinica_id' => $case['history']->id, 'tratamiento_id' => $case['treatment']->id]);
        $other = $this->clinicalUser('docente');
        $other->especialidades()->attach($case['clinic']->id, ['habilitado' => true]);

        $this->actingAs($other)->post(route('tratamientos-realizados.autorizar', $proposal->id))->assertNotFound();

        $this->assertSame('pendiente', $proposal->fresh()->estado);
    }

    public function test_each_treatment_requires_a_different_approved_history_progress(): void
    {
        $case = $this->clinicalCase();
        $flow = app(FlujoTratamiento::class);
        $firstProgress = $case['history']->sesionesAtencion()->firstOrFail();

        $firstProposal = $flow->proponer($case['student'], [
            'historia_clinica_id' => $case['history']->id,
            'tratamiento_id' => $case['treatment']->id,
            'sesion_atencion_id' => $firstProgress->id,
        ]);

        $this->expectException(ValidationException::class);
        $flow->proponer($case['student'], [
            'historia_clinica_id' => $case['history']->id,
            'tratamiento_id' => $case['treatment']->id,
        ]);

        $this->assertSame($firstProposal->id, $firstProgress->fresh()->tratamiento_realizado_id);
    }

    public function test_student_cannot_change_the_treatment_catalog(): void
    {
        $case = $this->clinicalCase();

        $this->actingAs($case['student'])->postJson(route('tratamientos.store'), ['nombre' => 'Alterado', 'costo' => 1, 'clinica_id' => $case['clinic']->id])->assertForbidden();

        $this->assertSame('100.00', $case['treatment']->fresh()->costo);
    }
}
