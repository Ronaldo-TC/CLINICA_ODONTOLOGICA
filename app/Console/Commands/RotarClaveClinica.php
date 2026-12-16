<?php

namespace App\Console\Commands;

use App\Models\Usuario;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RotarClaveClinica extends Command
{
    protected $signature = 'clinica:rotar-clave {usuario : Nombre de usuario existente} {--habilitar : Permitir login de una cuenta habilitada}';

    protected $description = 'Asigna una clave nueva sin mostrarla y revoca sesiones y tokens de la cuenta';

    public function handle(): int
    {
        $usuario = Usuario::where('nombre_usuario', $this->argument('usuario'))->first();
        if (! $usuario) {
            $this->error('No existe la cuenta activa en el registro de usuarios.');

            return self::FAILURE;
        }
        if ($this->option('habilitar') && ! $usuario->habilitado) {
            $this->error('La cuenta está deshabilitada. Requiere autorización administrativa para habilitarla.');

            return self::FAILURE;
        }
        if (! $this->input->isInteractive()) {
            $this->error('Ejecute el comando en una terminal interactiva.');

            return self::FAILURE;
        }
        $password = $this->secret('Nueva contraseña (16 a 72 bytes; no reutilizar claves)');
        $confirmation = $this->secret('Confirmar nueva contraseña');
        if (! is_string($password) || strlen($password) < 16 || strlen($password) > 72
            || ! preg_match('/[A-Z]/', $password) || ! preg_match('/[a-z]/', $password)
            || ! preg_match('/[0-9]/', $password) || $password !== $confirmation) {
            $this->error('La contraseña no cumple los requisitos o no coincide.');

            return self::FAILURE;
        }
        if (! $this->confirm('¿Rotar la clave y revocar todas las sesiones y tokens de esta cuenta?')) {
            return self::FAILURE;
        }
        DB::transaction(function () use ($usuario, $password): void {
            $actual = Usuario::lockForUpdate()->findOrFail($usuario->id);
            $actual->forceFill(['contrasena' => Hash::make($password)]);
            if ($this->option('habilitar') && $actual->habilitado) {
                $actual->permitir_login = true;
            }
            $actual->save();
            DB::table('sesiones')->where('usuario_id', $actual->id)->where('activa', true)
                ->update(['activa' => false, 'fin' => now(), 'updated_at' => now()]);
            $actual->tokens()->delete();
            if ($actual->email) {
                DB::table('password_reset_tokens')->where('email', $actual->email)->delete();
            }
        });
        $this->info('Clave rotada. Sesiones y tokens anteriores revocados.');

        return self::SUCCESS;
    }
}
