<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\SolicitudRadiologica;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\CreatesClinicalCase;
use Tests\TestCase;

class CajaReciboImprimibleTest extends TestCase
{
    use CreatesClinicalCase, DatabaseTransactions;

    public function test_cashier_can_print_an_individual_patient_receipt_with_the_current_balance(): void
    {
        $case = $this->approvedProgress();
        $case['history']->paciente->update([
            'ci' => '8456123',
            'nombre' => 'maría',
            'apellido_paterno' => 'flores',
            'apellido_materno' => 'quispe',
            'fecha_nacimiento' => '1995-04-12',
        ]);
        $case['student']->update(['nombre_completo' => 'estudiante prueba recibo']);
        $case['teacher']->update(['nombre_completo' => 'docente prueba recibo']);
        $case['realized']->update(['costo_cobrado' => 120]);
        $cashier = $this->clinicalUser('cajas');
        $cashier->update(['nombre_completo' => 'encargado caja prueba']);
        $receipt = $this->receipt($case, ['recibo' => 780001, 'cancelado' => 40, 'usuario_id' => $cashier->id]);
        $this->receipt($case, ['recibo' => 780002, 'cancelado' => 35, 'usuario_id' => $cashier->id]);

        $response = $this->actingAs($cashier)->get(route('cajas.recibo', $receipt));

        $response->assertOk()
            ->assertViewIs('cajas.recibo')
            ->assertSee(asset('images/recibos/formato-upea.png'), false)
            ->assertSee('Recibo de pago')
            ->assertSee('780001')
            ->assertSee('MARÍA FLORES QUISPE')
            ->assertSee('ESTUDIANTE PRUEBA RECIBO')
            ->assertSee('DOCENTE PRUEBA RECIBO')
            ->assertSee('ENCARGADO CAJA PRUEBA')
            ->assertSee('8456123')
            ->assertSee('12/04/1995')
            ->assertSee($case['history']->paciente->fresh()->edad.' AÑOS')
            ->assertSee('Ficha de admisión')
            ->assertSee('#'.$case['admission']->numero_ficha)
            ->assertSee('Tratamiento prueba')
            ->assertSee('Bs 40.00')
            ->assertSee('Bs 75.00')
            ->assertSee('Bs 45.00')
            ->assertSee('CUARENTA')
            ->assertSee('El recibo ocupa la mitad superior')
            ->assertSee(route('cajas.index'), false)
            ->assertSee('Nro:')
            ->assertSee('receipt-number__value', false)
            ->assertSee('font-family: Arial, Helvetica, sans-serif;', false)
            ->assertSee('font-size: 10pt;', false)
            ->assertSee('font-variant-numeric: lining-nums tabular-nums;', false)
            ->assertSee('<span class="receipt-value receipt-value--paciente-documento">C.I. 8456123</span>', false)
            ->assertSee('<span class="receipt-value receipt-value--paciente-nacimiento">F.N. 12/04/1995</span>', false)
            ->assertSee('<span class="receipt-value receipt-value--estudiante-firma">ESTUDIANTE PRUEBA RECIBO</span>', false)
            ->assertSee('<span class="receipt-value receipt-value--responsable">ENCARGADO CAJA PRUEBA</span>', false)
            ->assertSee('.receipt-value--responsable {', false)
            ->assertSee('left: 59%;', false)
            ->assertSee('.receipt-value--estudiante-firma {', false)
            ->assertSee('left: 5.5%;', false)
            ->assertSee('Imprimir solo datos')
            ->assertDontSee('Imprimir / Guardar PDF')
            ->assertSee('size: 215.9mm 279.4mm;', false)
            ->assertSee('height: 139.7mm;', false)
            ->assertSee('.receipt-template {', false)
            ->assertSee('display: none !important;', false);

        $indice = $this->get(route('cajas.index'))
            ->assertSee(route('cajas.recibo', $receipt), false)
            ->assertSee('Imprimir');
        $this->assertDoesNotMatchRegularExpression(
            '/href="'.preg_quote(route('cajas.recibo', $receipt), '/').'"[^>]*target="_blank"/',
            $indice->getContent(),
        );
        $this->assertDoesNotMatchRegularExpression(
            '/id="facturaRegistradaImprimir"[^>]*target="_blank"/',
            $indice->getContent(),
        );
    }

    public function test_receipt_printing_requires_authentication_and_a_cash_permission(): void
    {
        $case = $this->approvedProgress();
        $receipt = $this->receipt($case);

        $this->get(route('cajas.recibo', $receipt))->assertRedirectToRoute('auth.login');

        $student = $this->clinicalUser('estudiante');
        $this->actingAs($student)->get(route('cajas.recibo', $receipt))->assertForbidden();

        $student->givePermissionTo('cajas.crear');
        $this->get(route('cajas.recibo', $receipt))->assertOk();
    }

    public function test_void_receipt_is_marked_and_patient_content_is_escaped(): void
    {
        $case = $this->approvedProgress();
        $case['history']->paciente->update(['nombre' => '<script>alert(1)</script>']);
        $receipt = $this->receipt($case, ['habilitada' => false]);

        $response = $this->actingAs($this->clinicalUser('cajas'))->get(route('cajas.recibo', $receipt));

        $response->assertOk()
            ->assertSee('ANULADO')
            ->assertSee('&lt;SCRIPT&gt;ALERT(1)&lt;/SCRIPT&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_radiology_payment_has_an_individual_printable_receipt(): void
    {
        $case = $this->clinicalCase();
        $cashier = $this->clinicalUser('cajas');
        $request = SolicitudRadiologica::create([
            'historia_clinica_id' => $case['history']->id,
            'paciente_id' => $case['history']->paciente_id,
            'clinica_id' => $case['clinic']->id,
            'solicitante_id' => $case['student']->id,
            'docente_id' => $case['teacher']->id,
            'revisado_por' => $case['teacher']->id,
            'estado' => SolicitudRadiologica::AUTORIZADA,
            'descripcion' => 'Radiografía panorámica completa',
            'costo_autorizado' => 80,
            'fecha_revision' => now(),
        ]);
        $receipt = Caja::create([
            'solicitud_radiologica_id' => $request->id,
            'paciente_id' => $case['history']->paciente_id,
            'periodo_id' => $case['history']->periodo_id,
            'clinica_id' => $case['clinic']->id,
            'usuario_id' => $cashier->id,
            'recibo' => 780003,
            'monto' => 0,
            'costo_total' => 80,
            'cancelado' => 50,
            'habilitada' => true,
            'descripcion' => 'Radiografía panorámica completa',
            'ci' => 0,
            'tipo' => 'radiologia',
            'tipo_pago' => 'QR',
            'paciente_nombre_completo' => $case['history']->paciente->nombre_completo,
        ]);

        $this->actingAs($cashier)->get(route('cajas.recibo', $receipt))
            ->assertOk()
            ->assertSee('Estudio radiológico')
            ->assertSee('Radiografía panorámica completa')
            ->assertSee('Bs 50.00')
            ->assertSee('Bs 30.00');
    }

    /** @param array<string, mixed> $case */
    private function receipt(array $case, array $attributes = []): Caja
    {
        return Caja::create(array_merge([
            'tratamiento_realizado_id' => $case['realized']->id,
            'paciente_id' => $case['history']->paciente_id,
            'periodo_id' => $case['history']->periodo_id,
            'tratamiento_id' => $case['treatment']->id,
            'clinica_id' => $case['clinic']->id,
            'usuario_id' => $case['teacher']->id,
            'recibo' => 780000,
            'monto' => 0,
            'costo_total' => 120,
            'cancelado' => 40,
            'habilitada' => true,
            'descripcion' => 'Pago de tratamiento',
            'ci' => 0,
            'tipo' => 'tratamiento',
            'tipo_pago' => 'Efectivo',
            'paciente_nombre_completo' => $case['history']->paciente->nombre_completo,
        ], $attributes));
    }
}
