<?php

namespace App\Console\Commands;

use App\Models\Usuario;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DesactivarDemoClinica extends Command
{
    protected $signature = 'clinica:desactivar-demo {--force : Confirmar de forma explícita la desactivación}';

    protected $description = 'Deshabilita la cuenta demo del informe QA conservando sus relaciones históricas';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('¿Deshabilitar demo_estudiante y revocar sus sesiones?')) {
            return self::FAILURE;
        }
        DB::transaction(function (): void {
            $usuario = Usuario::where('nombre_usuario', 'demo_estudiante')->lockForUpdate()->first();
            if (! $usuario) {
                $this->info('La cuenta demo no existe.');

                return;
            }
            $usuario->forceFill(['habilitado' => false, 'permitir_login' => false, 'contrasena' => Hash::make(Str::random(64))])->save();
            DB::table('sesiones')->where('usuario_id', $usuario->id)->where('activa', true)
                ->update(['activa' => false, 'fin' => now(), 'updated_at' => now()]);
            $usuario->tokens()->delete();
            if ($usuario->email) {
                DB::table('password_reset_tokens')->where('email', $usuario->email)->delete();
            }
            $this->info('Cuenta demo deshabilitada. No se borraron registros clínicos.');
        });

        return self::SUCCESS;
    }
}
