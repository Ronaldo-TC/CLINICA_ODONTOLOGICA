<?php

namespace App\Providers;

use App\Models\Usuario;
use App\Support\FilesystemTolerante;
use App\Support\MenuBuilder;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Escritura de archivos tolerante a los avisos de `tempnam()` en Windows
        // (afecta a la compilación de vistas Blade).
        $this->app->singleton('files', fn () => new FilesystemTolerante);
    }

    public function boot(): void
    {
        Gate::before(
            fn (Usuario $usuario, string $habilidad): ?bool => $usuario->hasAnyRole(['admin', 'director']) ? true : null
        );
        RateLimiter::for('login-clinica', function (Request $request) {
            $cuenta = Str::lower(is_string($request->input('nombre_usuario')) ? $request->input('nombre_usuario') : '');
            $qaUser = Str::lower((string) config('clinica.qa.user', ''));
            $qaIp = (string) config('clinica.qa.ip', '');
            // Nunca se amplía el límite en producción ni para otras cuentas/IP.
            if (app()->environment('staging') && $qaUser !== '' && $cuenta === $qaUser
                && filter_var($qaIp, FILTER_VALIDATE_IP) && $request->ip() === $qaIp) {
                return Limit::perMinute(max(5, min(300, (int) config('clinica.qa.login_limit', 120))))
                    ->by('qa:'.hash('sha256', $cuenta.'|'.$qaIp));
            }

            return [Limit::perMinute(30)->by('ip:'.$request->ip()), Limit::perMinute(5)->by('cuenta:'.hash('sha256', $cuenta.'|'.$request->ip()))];
        });
        RateLimiter::for('recuperacion-clinica', function (Request $request) {
            $correo = Str::lower(trim(is_string($request->input('email')) ? $request->input('email') : ''));

            return [Limit::perMinute(10)->by('ip:'.$request->ip()), Limit::perMinute(2)->by('correo:'.hash('sha256', $correo.'|'.$request->ip()))];
        });
        Paginator::defaultView('pagination.tables');

        // Aplica a sidebar y topbar
        View::composer(
            ['layouts.partials.sidebar', 'layouts.partials.topbar'],
            function ($view) {

                // 1. Usuario autenticado: primero por Auth, luego por sesión custom
                $user = Auth::user()
                    ?? Usuario::with('roles', 'permissions')
                        ->find(session('user_id'));

                $sidebarRole = null;
                $sidebarRoleName = null;
                $sidebarMenu = [];

                if ($user) {
                    // Rol principal (primero de la lista)
                    $firstRole = $user->roles->first();

                    // Para el sidebar: descripción legible
                    $sidebarRole = $firstRole?->descripcion
                        ?? $firstRole?->name
                        ?? null;

                    // Por si necesitas el name técnico (ej. para clases CSS)
                    $sidebarRoleName = $firstRole?->name;

                    // Menú filtrado por permisos del usuario
                    $request = request();
                    $menuKey = 'clinica.sidebar.menu.'.$user->id;
                    if (! $request->attributes->has($menuKey)) {
                        $request->attributes->set($menuKey, MenuBuilder::forUser($user));
                    }
                    $sidebarMenu = $request->attributes->get($menuKey);
                }

                $view->with([
                    'sidebarUser' => $user,
                    'sidebarRole' => $sidebarRole,       // descripción legible
                    'sidebarRoleName' => $sidebarRoleName,   // 'admin', 'docente', etc.
                    'sidebarMenu' => $sidebarMenu,
                ]);
            }
        );
    }
}
