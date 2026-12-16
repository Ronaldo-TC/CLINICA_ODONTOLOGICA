<?php

namespace Tests\Feature;

use App\Notifications\CorreoSeguridad;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;
use Tests\UsesAuthDatabase;

class RecuperacionCuentaTest extends TestCase
{
    use UsesAuthDatabase;

    public function test_correo_requiere_clave_actual_y_verificacion(): void
    {
        Notification::fake();
        $user = $this->createUser();
        $this->actingAs($user)->put(route('auth.email.update'), ['email' => 'qa@example.com', 'current_password' => 'incorrecta'])->assertSessionHasErrors('current_password');
        $this->assertNull($user->fresh()->email);
        $this->put(route('auth.email.update'), ['email' => 'QA@example.com', 'current_password' => 'clave-anterior'])->assertSessionHasNoErrors();
        $this->assertSame('qa@example.com', $user->fresh()->email);
        $this->assertNull($user->fresh()->email_verified_at);
        Notification::assertSentTo($user, CorreoSeguridad::class, function ($notification) {
            $this->get($notification->url)->assertRedirect(route('auth.profile'));

            return $notification->tipo === 'verificar';
        });
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_recuperacion_no_revela_cuentas_y_solo_envia_a_verificadas(): void
    {
        Notification::fake();
        $user = $this->createUser(['email' => 'qa@example.com']);
        $respuesta = $this->post(route('password.email'), ['email' => 'qa@example.com'])->assertSessionHas('status');
        $mensaje = session('status');
        Notification::assertNothingSent();
        $this->post(route('password.email'), ['email' => 'otro@example.com'])->assertSessionHas('status', $mensaje);
        $user->forceFill(['email_verified_at' => now()])->save();
        $this->post(route('password.email'), ['email' => 'qa@example.com'])->assertSessionHas('status', $mensaje);
        Notification::assertSentTo($user, CorreoSeguridad::class);
    }

    public function test_token_de_un_uso_revoca_sesiones_y_rechaza_reutilizacion(): void
    {
        $user = $this->createUser(['email' => 'qa@example.com', 'email_verified_at' => now()]);
        $this->insertSession($user, 'otra-sesion');
        $user->createToken('testing');
        $token = Password::broker()->createToken($user);
        $datos = ['email' => $user->email, 'token' => $token, 'password' => 'NuevaClave2026', 'password_confirmation' => 'NuevaClave2026'];
        $this->post(route('password.update'), $datos)->assertRedirect(route('auth.login'));
        $this->assertTrue(Hash::check('NuevaClave2026', $user->fresh()->contrasena));
        $this->assertDatabaseMissing('sesiones', ['usuario_id' => $user->id, 'activa' => true]);
        $this->assertSame(0, $user->tokens()->count());
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->post(route('password.update'), $datos)->assertSessionHasErrors('email');
    }

    public function test_token_expirado_no_cambia_la_clave(): void
    {
        $user = $this->createUser(['email' => 'qa@example.com', 'email_verified_at' => now()]);
        $token = Password::broker()->createToken($user);
        DB::table('password_reset_tokens')->where('email', $user->email)->update(['created_at' => now()->subMinutes(31)]);
        $this->post(route('password.update'), ['email' => $user->email, 'token' => $token, 'password' => 'NuevaClave2026', 'password_confirmation' => 'NuevaClave2026'])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('clave-anterior', $user->fresh()->contrasena));
    }

    public function test_login_limita_intentos_repetidos(): void
    {
        $user = $this->createUser();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('auth.login.post'), ['nombre_usuario' => $user->nombre_usuario, 'contrasena' => 'incorrecta'])->assertUnprocessable();
        }
        $this->postJson(route('auth.login.post'), ['nombre_usuario' => $user->nombre_usuario, 'contrasena' => 'incorrecta'])->assertTooManyRequests();
    }
}
