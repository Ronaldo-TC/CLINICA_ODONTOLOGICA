<?php

namespace Tests\Feature;

use Database\Seeders\UsersSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use Tests\UsesAuthDatabase;

class UticQaSecurityTest extends TestCase
{
    use UsesAuthDatabase;

    public function test_qa_aliases_do_not_bypass_authentication_or_permission(): void
    {
        foreach (['/tabla', '/buscar-usuarios'] as $path) {
            $this->getJson($path)->assertUnauthorized();
        }
        $user = $this->createUser();
        foreach (['/tabla', '/buscar-usuarios'] as $path) {
            $this->actingAs($user)->getJson($path)->assertForbidden();
        }
    }

    public function test_production_blocks_the_user_seeder_before_creating_accounts(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->expectException(\RuntimeException::class);
        (new UsersSeeder)->run();
    }

    public function test_demo_disabling_revokes_sessions_and_changes_password_without_deleting_account(): void
    {
        $user = $this->createUser(['nombre_usuario' => 'demo_estudiante']);
        $this->createActiveSession($user, 'demo-session');
        $this->artisan('clinica:desactivar-demo', ['--force' => true])->assertSuccessful();
        $this->assertDatabaseHas('usuarios', ['id' => $user->id, 'habilitado' => false, 'permitir_login' => false]);
        $this->assertDatabaseHas('sesiones', ['token' => 'demo-session', 'activa' => false]);
        $this->assertFalse(Hash::check('clave-anterior', $user->fresh()->contrasena));
    }

    public function test_last_access_is_not_written_again_during_same_minute(): void
    {
        $this->freezeTime();
        $user = $this->createUser();
        $session = $this->createActiveSession($user, 'qa-heartbeat');
        $last = now()->subSeconds(10)->format('Y-m-d H:i:s');
        DB::table('sesiones')->where('token', 'qa-heartbeat')->update(['ultimo_acceso' => $last]);
        $this->actingAs($user)->withSession($session)->getJson(route('notificaciones.ultimas'))->assertOk();
        $this->assertDatabaseHas('sesiones', ['token' => 'qa-heartbeat', 'ultimo_acceso' => $last]);
    }
}
