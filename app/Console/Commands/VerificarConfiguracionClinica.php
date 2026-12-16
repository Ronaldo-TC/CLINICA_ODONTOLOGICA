<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class VerificarConfiguracionClinica extends Command
{
    protected $signature = 'clinica:verificar-configuracion';

    protected $description = 'Verifica prerrequisitos de seguridad y conexión sin imprimir secretos';

    public function handle(): int
    {
        $errors = [];
        $key = (string) config('app.key');
        $raw = str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7), true) : $key;
        if (! is_string($raw) || ! in_array(strlen($raw), [16, 32], true)) {
            $errors[] = 'APP_KEY vacía o inválida.';
        }
        if (config('app.debug')) {
            $errors[] = 'APP_DEBUG activo.';
        }
        try {
            $connection = DB::connection();
            if ($connection->getDriverName() !== 'sqlite' && trim((string) $connection->getConfig('password')) === '') {
                $errors[] = 'DB_PASSWORD vacía.';
            }
            $connection->getPdo();
        } catch (\Throwable) {
            $errors[] = 'No se pudo establecer la conexión a la base de datos.';
        }
        if (app()->environment('production')) {
            if (! str_starts_with((string) config('app.url'), 'https://')) {
                $errors[] = 'APP_URL debe utilizar HTTPS en producción.';
            }
            if (! config('session.secure')) {
                $errors[] = 'SESSION_SECURE_COOKIE debe estar activo en producción.';
            }
        }
        foreach ($errors as $error) {
            $this->error($error);
        }
        if ($errors !== []) {
            return self::FAILURE;
        }
        $this->info('Configuración básica válida. No sustituye una auditoría de seguridad.');

        return self::SUCCESS;
    }
}
