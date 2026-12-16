<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RequireProductionDatabasePassword
{
    public function handle(Request $request, Closure $next): Response
    {
        // No asumir que una contraseña vacía de MySQL es válida en producción.
        if (app()->environment('production')) {
            $connection = DB::connection();
            if ($connection->getDriverName() !== 'sqlite' && trim((string) $connection->getConfig('password')) === '') {
                abort(503, 'Configuración del servicio incompleta.');
            }
        }

        return $next($request);
    }
}
