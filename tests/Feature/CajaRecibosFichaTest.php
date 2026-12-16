<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\Clinica;
use App\Models\TratamientoRealizado;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\CreatesClinicalCase;
use Tests\TestCase;

class CajaRecibosFichaTest extends TestCase
{
    use CreatesClinicalCase, DatabaseTransactions;

    public function test_cashier_searches_by_partial_ci_or_full_name_and_selects_the_admission(): void
    {
        $case = $this->approvedProgress();
        $case['history']->paciente->update(['ci' => 'AJAX739125', 'nombre' => 'AmaliaCajaAjax', 'apellido_paterno' => 'Montes', 'apellido_materno' => 'Rojas']);
        $case['student']->update(['ci' => 'EST739126', 'nombre_completo' => 'Estudiante Caja Busqueda']);
        $case['admission']->update(['fecha_admision' => '2026-10-08']);
        $this->actingAs($this->clinicalUser('cajas'));

        $this->getJson(route('cajas.buscar-pacientes', ['buscar' => '7391']))
            ->assertOk()->assertJsonCount(1, 'fichas')
            ->assertJsonPath('fichas.0.ficha', $case['admission']->numero_ficha)
            ->assertJsonPath('fichas.0.ci', 'AJAX739125')
            ->assertJsonPath('fichas.0.fecha', '08/10/2026');
        $this->getJson(route('cajas.buscar-pacientes', ['buscar' => 'EST739126']))
            ->assertOk()->assertJsonPath('fichas.0.estudiantes.0.ci', 'EST739126');
        $this->getJson(route('cajas.buscar-pacientes', ['buscar' => 'Estudiante Caja Busqueda']))
            ->assertOk()->assertJsonPath('fichas.0.estudiantes.0.nombre', 'Estudiante Caja Busqueda');
        $this->getJson(route('cajas.buscar-pacientes', ['buscar' => 'Rojas AmaliaCajaAjax Montes']))
            ->assertOk()->assertJsonCount(1, 'fichas')
            ->assertJsonPath('fichas.0.paciente', 'AmaliaCajaAjax Montes Rojas');
        $this->getJson(route('cajas.buscar-ficha', ['ficha' => $case['admission']->numero_ficha]))
            ->assertOk()->assertJsonPath('estudiante', $case['student']->nombre_completo)
            ->assertJsonPath('atenciones.0.id', $case['realized']->id);
        $this->get(route('cajas.index'))->assertSee('Buscar por CI o nombre del estudiante o paciente')
            ->assertSee('role="combobox"', false)->assertSee('role="listbox"', false)
            ->assertSee('Paciente y ficha')
            ->assertSee('Servicios autorizados')
            ->assertSee('Datos del pago')
            ->assertSee('Se asigna automáticamente al registrar el pago.')
            ->assertDontSee('id="caja-buscar-paciente"', false)->assertDontSee('id="caja-buscar-ficha"', false);
    }

    public function test_patient_search_finds_the_admission_student_when_it_differs_from_the_history_student(): void
    {
        $case = $this->clinicalCase();
        $case['student']->update(['ci' => 'EST789321', 'nombre_completo' => 'Estudiante Caja Legacy']);
        $otherStudent = $this->clinicalUser('estudiante');
        $otherStudent->especialidades()->attach($case['clinic']->id, ['habilitado' => true]);
        $case['history']->update(['estudiante_id' => $otherStudent->id]);
        $this->actingAs($this->clinicalUser('cajas'));

        $this->getJson(route('cajas.buscar-pacientes', ['buscar' => 'EST789321']))
            ->assertOk()->assertJsonFragment(['ci' => 'EST789321']);
        $this->getJson(route('cajas.buscar-pacientes', ['buscar' => 'Estudiante Caja Legacy']))
            ->assertOk()->assertJsonFragment(['nombre' => 'Estudiante Caja Legacy']);
    }

    public function test_patient_search_lists_multiple_admissions_once_and_filters_by_clinic(): void
    {
        $case = $this->clinicalCase();
        $other = $this->clinicalCase();
        $patient = $case['history']->paciente;
        $patient->update(['nombre' => 'VariasFichasCajaAjax']);
        $other['admission']->update(['paciente_id' => $patient->id]);
        $other['history']->update(['paciente_id' => $patient->id]);
        $extraHistory = $case['history']->replicate();
        $extraHistory->save();
        $unassignedAdmission = $case['admission']->replicate();
        $unassignedAdmission->save();
        $this->actingAs($this->clinicalUser('cajas'));

        $this->getJson(route('cajas.buscar-pacientes', ['buscar' => 'VariasFichasCajaAjax']))
            ->assertOk()->assertJsonCount(2, 'fichas')
            ->assertJsonPath('fichas.0.ficha', $other['admission']->numero_ficha)
            ->assertJsonPath('fichas.1.ficha', $case['admission']->numero_ficha);
        $this->getJson(route('cajas.buscar-pacientes', ['buscar' => 'VariasFichasCajaAjax', 'clinica_id' => $case['clinic']->id]))
            ->assertOk()->assertJsonCount(1, 'fichas')
            ->assertJsonPath('fichas.0.ficha', $case['admission']->numero_ficha);
        $this->getJson(route('cajas.buscar-pacientes', ['buscar' => 'SinResultadosCajaAjax']))
            ->assertOk()->assertJsonCount(0, 'fichas')->assertJsonPath('hay_mas', false);
    }

    public function test_patient_search_limits_results_and_indicates_more_matches(): void
    {
        $case = $this->clinicalCase();
        $case['history']->paciente->update(['nombre' => 'LimiteFichasCajaAjax']);
        for ($index = 0; $index < 20; $index++) {
            $admission = $case['admission']->replicate();
            $admission->save();
            $history = $case['history']->replicate();
            $history->admision_id = $admission->id;
            $history->save();
        }

        $this->actingAs($this->clinicalUser('cajas'))->getJson(route('cajas.buscar-pacientes', ['buscar' => 'LimiteFichasCajaAjax']))
            ->assertOk()->assertJsonCount(20, 'fichas')->assertJsonPath('hay_mas', true);
    }

    public function test_patient_search_rejects_invalid_queries_with_422(): void
    {
        $this->actingAs($this->clinicalUser('cajas'));

        $this->getJson(route('cajas.buscar-pacientes'))->assertUnprocessable()->assertJsonValidationErrors('buscar');
        $this->getJson(route('cajas.buscar-pacientes', ['buscar' => 'A']))->assertUnprocessable()
            ->assertJsonPath('errors.buscar.0', 'Ingrese al menos dos caracteres del CI o nombre del estudiante o paciente.');
        $this->getJson(route('cajas.buscar-pacientes', ['buscar' => str_repeat('A', 101)]))
            ->assertUnprocessable()->assertJsonValidationErrors('buscar');
        $this->getJson(route('cajas.buscar-pacientes', ['buscar' => 'Paciente', 'clinica_id' => 0]))
            ->assertUnprocessable()->assertJsonValidationErrors('clinica_id');
    }

    public function test_patient_search_requires_login_and_forbids_students_with_403(): void
    {
        $this->get(route('cajas.buscar-pacientes', ['buscar' => 'Paciente']))->assertRedirectToRoute('auth.login');
        $this->actingAs($this->clinicalUser('estudiante'))->getJson(route('cajas.buscar-pacientes', ['buscar' => 'Paciente']))
            ->assertForbidden();
    }

    public function test_cashier_with_create_permission_can_search_patients_and_admissions(): void
    {
        $case = $this->approvedProgress();
        $cashier = $this->clinicalUser('estudiante');
        $cashier->givePermissionTo('cajas.crear');

        $this->assertFalse($cashier->can('cajas.ver'));

        $this->actingAs($cashier)->getJson(route('cajas.buscar-pacientes', ['buscar' => $case['history']->paciente->nombre]))
            ->assertOk()->assertJsonPath('fichas.0.ficha', $case['admission']->numero_ficha);
        $this->getJson(route('cajas.buscar-ficha', ['ficha' => $case['admission']->numero_ficha]))
            ->assertOk()->assertJsonPath('ficha', $case['admission']->numero_ficha);
    }

    public function test_cashier_finds_assigned_student_patient_and_authorized_treatments_by_admission_number(): void
    {
        $case = $this->approvedProgress();
        $this->clinicalCase();

        $response = $this->actingAs($this->clinicalUser('cajas'))->getJson(route('cajas.buscar-ficha', ['ficha' => $case['admission']->numero_ficha, 'clinica_id' => $case['clinic']->id]))
            ->assertOk()->assertJsonPath('ficha', $case['admission']->numero_ficha)->assertJsonPath('atenciones.0.estudiante', $case['student']->nombre_completo)
            ->assertJsonPath('atenciones.0.paciente', $case['history']->paciente->nombre_completo)->assertJsonPath('atenciones.0.id', $case['realized']->id);

        $this->assertCount(1, $response->json('atenciones'));
        $this->get(route('cajas.index'))->assertOk()->assertSee('Número de ficha de admisión')->assertSee('Precios de tratamientos por clínica');
    }

    public function test_multiple_receipts_accumulate_payments_and_cannot_exceed_authorized_balance(): void
    {
        $case = $this->approvedProgress();
        $case['realized']->update(['costo_cobrado' => 100]);
        $this->actingAs($this->clinicalUser('cajas'));
        $first = $this->postJson(route('cajas.store'), $this->receipt($case, 1900000101, 30))->assertCreated()->json('id');
        $this->postJson(route('cajas.store'), $this->receipt($case, 1900000102, 25))->assertCreated();

        $response = $this->getJson(route('cajas.buscar-ficha', ['ficha' => $case['admission']->numero_ficha, 'clinica_id' => $case['clinic']->id]))->assertOk();
        $this->assertSame(55.0, (float) $response->json('atenciones.0.cancelado_anterior'));
        $this->assertSame(45, $response->json('atenciones.0.saldo'));
        $this->assertSame('30.00', Caja::findOrFail($first)->cancelado);
        $this->postJson(route('cajas.store'), $this->receipt($case, 1900000103, 50))->assertUnprocessable()->assertJsonValidationErrors('cancelado');
        $this->assertSame(2, Caja::query()->where('tratamiento_realizado_id', $case['realized']->id)->count());

        $this->get(route('cajas.index'))
            ->assertOk()
            ->assertSee('table-pagination');

        $tableResponse = $this->getJson(route('cajas.tabla', ['clinica_id' => $case['clinic']->id]))
            ->assertOk()
            ->assertJsonPath('total', 2);

        $this->assertStringContainsString((string) Caja::findOrFail($first)->recibo, $tableResponse->json('filas'));
        $this->assertStringContainsString('table-pagination', $tableResponse->json('paginacion'));
    }

    public function test_cash_index_splits_paid_and_pending_authorized_treatments(): void
    {
        $paidCase = $this->approvedProgress();
        $paidCase['realized']->update(['costo_cobrado' => 100]);
        $pendingCase = $this->approvedProgress();
        $pendingCase['realized']->update(['costo_cobrado' => 120]);
        $this->actingAs($this->clinicalUser('cajas'));
        $reciboId = $this->postJson(route('cajas.store'), $this->receipt($paidCase, 1900000190, 100))
            ->assertCreated()
            ->json('id');

        $response = $this->get(route('cajas.index'))
            ->assertOk()
            ->assertSee('Recibos pagados')
            ->assertSee('Faltan pagar')
            ->assertSee('Pago individual')
            ->assertSee('Buscar por CI o nombre del estudiante...')
            ->assertSee('data-payment-state="pagado"', false)
            ->assertSee('data-payment-state="pendiente"', false)
            ->assertSee('data-cobrar-tratamiento', false);

        $this->assertSame(2, substr_count($response->getContent(), 'id="filtro-tratamientos-'));

        $response->assertViewHas('recibosPagadosCaja', fn ($items): bool => $items
            ->pluck('recibo.id')->contains($reciboId));
        $response->assertViewHas('tratamientosPagadosCaja', fn ($items): bool => $items
            ->pluck('tratamiento.id')->contains($paidCase['realized']->id));
        $response->assertViewHas('tratamientosPendientesCaja', fn ($items): bool => $items
            ->pluck('tratamiento.id')->contains($pendingCase['realized']->id)
            && ! $items->pluck('tratamiento.id')->contains($paidCase['realized']->id));
        $response->assertViewHas('resumenTratamientosCaja', fn (array $resumen): bool => $resumen['pagados'] >= 1
            && $resumen['pendientes'] >= 1
            && $resumen['saldo_pendiente'] >= 120);

        $this->get(route('cajas.recibo', Caja::findOrFail($reciboId)))
            ->assertOk()
            ->assertSee($paidCase['treatment']->nombre)
            ->assertDontSee('Servicios incluidos en el recibo');
    }

    public function test_cash_index_groups_pending_treatments_by_student_patient_and_admission(): void
    {
        $groupedCase = $this->approvedProgress();
        $groupedCase['realized']->update(['costo_cobrado' => 100]);
        $secondTreatment = $groupedCase['treatment']->replicate();
        $secondTreatment->nombre = 'Segundo tratamiento agrupado';
        $secondTreatment->costo = 80;
        $secondTreatment->save();
        $secondRealized = TratamientoRealizado::create([
            'historia_clinica_id' => $groupedCase['history']->id,
            'tratamiento_id' => $secondTreatment->id,
            'clinica_id' => $groupedCase['clinic']->id,
            'estado' => 'en_proceso',
            'autorizado_por' => $groupedCase['teacher']->id,
            'fecha_autorizacion' => now(),
            'costo_cobrado' => 80,
            'pieza_dental' => '17',
        ]);
        $separateCase = $this->approvedProgress();
        $separateCase['realized']->update(['costo_cobrado' => 120]);

        $response = $this->actingAs($this->clinicalUser('cajas'))->get(route('cajas.index'))
            ->assertOk()
            ->assertSee('Segundo tratamiento agrupado')
            ->assertSee($separateCase['treatment']->nombre)
            ->assertSee('2 tratamientos')
            ->assertSee('Cobrar solicitud');

        $this->assertSame(1, substr_count($response->getContent(), 'data-payment-request-patient="'.$groupedCase['history']->paciente_id.'"'));
        $this->assertSame(1, substr_count($response->getContent(), 'data-payment-request-patient="'.$separateCase['history']->paciente_id.'"'));

        $response->assertViewHas('solicitudesPendientesCaja', function ($solicitudes) use ($groupedCase, $secondRealized, $separateCase): bool {
            $solicitudAgrupada = $solicitudes->first(fn (array $solicitud): bool => $solicitud['paciente']?->id === $groupedCase['history']->paciente_id);
            $solicitudSeparada = $solicitudes->first(fn (array $solicitud): bool => $solicitud['paciente']?->id === $separateCase['history']->paciente_id);

            if (! is_array($solicitudAgrupada) || ! is_array($solicitudSeparada)) {
                return false;
            }

            return $solicitudAgrupada['paciente']->id !== $solicitudSeparada['paciente']->id
                && $solicitudAgrupada['tratamientos']->count() === 2
                && $solicitudAgrupada['tratamientos']->pluck('tratamiento.id')->contains($secondRealized->id)
                && $solicitudSeparada['tratamientos']->count() === 1;
        });
    }

    public function test_admission_lookup_autocompletes_assignment_without_selecting_a_clinic_or_having_authorized_treatments(): void
    {
        $case = $this->clinicalCase();

        $this->actingAs($this->clinicalUser('cajas'))->getJson(route('cajas.buscar-ficha', ['ficha' => $case['admission']->numero_ficha]))
            ->assertOk()->assertJsonPath('paciente', $case['history']->paciente->nombre_completo)
            ->assertJsonPath('estudiante', $case['student']->nombre_completo)
            ->assertJsonPath('clinica_id', $case['clinic']->id)->assertJsonCount(0, 'atenciones');
    }

    public function test_admission_with_multiple_designated_students_requires_selecting_the_clinic_for_student_autocomplete(): void
    {
        $case = $this->clinicalCase();
        $other = $this->clinicalCase();
        $other['history']->update(['admision_id' => $case['admission']->id, 'paciente_id' => $case['history']->paciente_id]);
        $this->actingAs($this->clinicalUser('cajas'));

        $this->getJson(route('cajas.buscar-ficha', ['ficha' => $case['admission']->numero_ficha]))->assertOk()
            ->assertJsonPath('paciente', $case['history']->paciente->nombre_completo)
            ->assertJsonPath('estudiante', null)->assertJsonPath('clinica_id', null);
        $this->getJson(route('cajas.buscar-ficha', ['ficha' => $case['admission']->numero_ficha, 'clinica_id' => $other['clinic']->id]))->assertOk()
            ->assertJsonPath('estudiante', $other['student']->nombre_completo)->assertJsonPath('clinica_id', $other['clinic']->id);
    }

    public function test_receipt_number_is_assigned_automatically_and_client_number_is_ignored(): void
    {
        $case = $this->approvedProgress();
        $case['realized']->update(['costo_cobrado' => 100]);
        $this->actingAs($this->clinicalUser('cajas'));
        $firstPayload = $this->receipt($case, 1900000104, 10);
        unset($firstPayload['recibo']);
        $first = $this->postJson(route('cajas.store'), $firstPayload)->assertCreated();
        $second = $this->postJson(route('cajas.store'), $this->receipt($case, 1900000104, 10))->assertCreated();

        $numeroPrimero = (int) $first->json('registro.recibo');
        $numeroSegundo = (int) $second->json('registro.recibo');

        $this->assertSame($numeroPrimero + 1, $numeroSegundo);
        $this->assertDatabaseHas('cajas', ['id' => $first->json('id'), 'recibo' => $numeroPrimero]);
        $this->assertSame(2, Caja::query()->where('tratamiento_realizado_id', $case['realized']->id)->count());
    }

    public function test_receipt_uses_case_data_and_rejects_wrong_admission_or_clinic(): void
    {
        $case = $this->approvedProgress();
        $case['realized']->update(['costo_cobrado' => 100]);
        $other = $this->clinicalCase();
        $this->actingAs($this->clinicalUser('cajas'));

        $this->postJson(route('cajas.store'), [...$this->receipt($case, 1900000105, 10), 'ficha' => $other['admission']->numero_ficha])->assertUnprocessable()->assertJsonValidationErrors('ficha');
        $this->postJson(route('cajas.store'), [...$this->receipt($case, 1900000105, 10), 'clinica_id' => $other['clinic']->id])->assertUnprocessable()->assertJsonValidationErrors('clinica_id');
        $response = $this->postJson(route('cajas.store'), [...$this->receipt($case, 1900000105, 10), 'paciente_nombre_completo' => 'Paciente inventado', 'costo_total' => 1, 'usuario_id' => $case['student']->id])->assertCreated();
        $this->assertDatabaseHas('cajas', ['id' => $response->json('id'), 'paciente_id' => $case['history']->paciente_id, 'costo_total' => 100, 'usuario_id' => auth()->id()]);
    }

    public function test_disabled_receipts_are_excluded_and_edit_cannot_overpay(): void
    {
        $case = $this->approvedProgress();
        $case['realized']->update(['costo_cobrado' => 100]);
        $this->actingAs($this->clinicalUser('cajas'));
        $first = $this->postJson(route('cajas.store'), $this->receipt($case, 1900000106, 30))->assertCreated()->json('id');
        $this->postJson(route('cajas.store'), [...$this->receipt($case, 1900000107, 100), 'habilitada' => false])->assertCreated();
        $this->postJson(route('cajas.store'), $this->receipt($case, 1900000108, 50))->assertCreated();

        $this->putJson(route('cajas.update', $first), $this->receipt($case, 1900000106, 60))->assertUnprocessable()->assertJsonValidationErrors('cancelado');

        $this->assertSame('30.00', Caja::findOrFail($first)->cancelado);
        $response = $this->getJson(route('cajas.datos', $first))->assertOk();
        $this->assertSame(50.0, (float) $response->json('cancelado_anterior'));
        $this->assertSame($case['student']->nombre_completo, $response->json('atencion.historia_clinica.estudiante.nombre_completo'));
    }

    public function test_missing_ficha_or_wrong_clinic_returns_404_and_student_cannot_read_cash_lookup(): void
    {
        $case = $this->approvedProgress();
        $otherClinic = Clinica::query()->where('id', '!=', $case['clinic']->id)->firstOrFail();
        $this->actingAs($this->clinicalUser('cajas'))->getJson(route('cajas.buscar-ficha', ['ficha' => $case['admission']->numero_ficha, 'clinica_id' => $otherClinic->id]))->assertNotFound();
        $this->actingAs($case['student'])->getJson(route('cajas.buscar-ficha', ['ficha' => $case['admission']->numero_ficha]))->assertForbidden();
    }

    /** @param array<string, mixed> $case @return array<string, mixed> */
    private function receipt(array $case, int $number, int $amount): array
    {
        return ['tratamiento_realizado_id' => $case['realized']->id, 'ficha' => $case['admission']->numero_ficha, 'clinica_id' => $case['clinic']->id,
            'recibo' => $number, 'cancelado' => $amount, 'habilitada' => true];
    }
}
