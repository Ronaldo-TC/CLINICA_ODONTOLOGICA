<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Notifications\CorreoSeguridad;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RecuperacionController extends Controller
{
    public function correo(Request $request): RedirectResponse
    {
        $usuario = $request->user('web');
        $request->merge(['email' => is_string($request->input('email')) ? Str::lower(trim($request->input('email'))) : $request->input('email')]);
        $datos = $request->validate([
            'email' => ['required', 'email:rfc', 'max:254', Rule::unique('usuarios', 'email')->ignore($usuario->id)],
            'current_password' => ['required', 'string', 'max:1024'],
        ], ['email.unique' => 'Este correo ya está registrado.', 'email.email' => 'Ingresa un correo válido.']);

        $usuario = DB::transaction(function () use ($usuario, $datos): Usuario {
            $actual = Usuario::query()->lockForUpdate()->findOrFail($usuario->id);
            if (! $this->coincide($datos['current_password'], $actual->contrasena)) {
                throw ValidationException::withMessages(['current_password' => 'La contraseña actual no es correcta.']);
            }
            if ($actual->email !== $datos['email']) {
                if ($actual->email) {
                    Password::broker()->deleteToken($actual);
                }
                $actual->forceFill(['email' => $datos['email'], 'email_verified_at' => null])->save();
                Password::broker()->deleteToken($actual);
            }

            return $actual;
        });

        if ($usuario->email_verified_at) {
            return back()->with('status', 'El correo ya está verificado.');
        }

        return $this->enviarVerificacion($usuario);
    }

    private function enviarVerificacion(Usuario $usuario): RedirectResponse
    {
        try {
            $url = URL::temporarySignedRoute('auth.email.verify', now()->addHour(), [
                'id' => $usuario->id, 'hash' => hash('sha256', $usuario->email),
            ], absolute: false);
            $url = rtrim(config('app.url'), '/').$url;
            $this->comprobarCorreo();
            $usuario->notify(new CorreoSeguridad('verificar', $url));

            return back()->with('status', 'Correo guardado. Revisa tu bandeja de entrada para verificarlo.');
        } catch (\Throwable $e) {
            // No registrar contenido de correos ni enlaces secretos.
            return back()->withErrors(['email' => 'Correo guardado, pero no se pudo enviar la verificación. Reintenta o contacta con administración.']);
        }
    }

    public function verificar(Request $request, int $id, string $hash): RedirectResponse
    {
        abort_unless((int) $request->user('web')->id === $id, 403);
        DB::transaction(function () use ($id, $hash): void {
            $usuario = Usuario::query()->lockForUpdate()->findOrFail($id);
            abort_unless($usuario->email && hash_equals(hash('sha256', $usuario->email), $hash), 403);
            if (! $usuario->email_verified_at) {
                $usuario->forceFill(['email_verified_at' => now()])->save();
            }
        });

        return redirect()->route('auth.profile')->with('status', 'Correo verificado. Ya puedes recuperar tu contraseña.');
    }

    public function solicitar(): Response
    {
        return response()->view('auth.recovery', ['modo' => 'solicitar'])->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function enviar(Request $request): RedirectResponse
    {
        $request->merge(['email' => is_string($request->input('email')) ? Str::lower(trim($request->input('email'))) : $request->input('email')]);
        $datos = $request->validate(['email' => ['required', 'email:rfc', 'max:254']]);
        $usuario = Usuario::habilitados()->whereNotNull('email_verified_at')->where('email', $datos['email'])->first();
        if ($usuario) {
            try {
                $envio = DB::transaction(function () use ($usuario): ?array {
                    $actual = Usuario::habilitados()->whereNotNull('email_verified_at')->lockForUpdate()->find($usuario->id);
                    if (! $actual || $actual->email !== $usuario->email || Password::broker()->getRepository()->recentlyCreatedToken($actual)) {
                        return null;
                    }
                    $token = Password::broker()->createToken($actual);

                    return [$actual, $token];
                });
                if ($envio) {
                    $this->comprobarCorreo();
                    [$actual, $token] = $envio;
                    $actual->notify(new CorreoSeguridad('restablecer', rtrim(config('app.url'), '/').route('password.reset', ['token' => $token, 'email' => $actual->email], false)));
                }
            } catch (\Throwable $e) {
                // Respuesta uniforme; nunca registrar el token ni revelar cuentas.
            }
        }

        return back()->with('status', 'Si existe una cuenta habilitada con ese correo verificado, recibirás un enlace. Revisa también correo no deseado.');
    }

    public function formulario(Request $request, string $token): Response
    {
        return response()->view('auth.recovery', ['modo' => 'restablecer', 'token' => $token, 'email' => $request->query('email', '')])->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function restablecer(Request $request): RedirectResponse
    {
        $request->merge(['email' => is_string($request->input('email')) ? Str::lower(trim($request->input('email'))) : $request->input('email')]);
        $datos = $request->validate([
            'email' => ['required', 'email:rfc', 'max:254'],
            'token' => ['required', 'string', 'max:128'],
            'password' => ['bail', 'required', 'string', 'min:12', 'max:72', 'confirmed', 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/', function ($attribute, $value, $fail) {
                if (strlen($value) > 72) {
                    $fail('La contraseña no puede superar 72 bytes.');
                }
            }],
        ], ['password.min' => 'Usa al menos 12 caracteres.', 'password.regex' => 'Incluye una mayúscula, una minúscula y un número.', 'password.confirmed' => 'Las contraseñas no coinciden.']);
        $usuario = DB::transaction(function () use ($datos): ?Usuario {
            $actual = Usuario::habilitados()->whereNotNull('email_verified_at')->where('email', $datos['email'])->lockForUpdate()->first();
            if (! $actual || ! Password::broker()->tokenExists($actual, $datos['token'])) {
                return null;
            }
            $actual->forceFill(['contrasena' => Hash::make($datos['password'])])->save();
            Password::broker()->deleteToken($actual);
            DB::table('sesiones')->where('usuario_id', $actual->id)->where('activa', true)->update(['activa' => false, 'fin' => now(), 'updated_at' => now()]);
            $actual->tokens()->delete();

            return $actual;
        });
        if (! $usuario) {
            return back()->withErrors(['email' => 'El enlace es inválido o expiró. Solicita uno nuevo.']);
        }
        $request->attributes->set('bitacora.usuario', $usuario);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('auth.login')->with('status', 'Contraseña actualizada. Inicia sesión con tu nueva contraseña.');
    }

    private function comprobarCorreo(): void
    {
        if (app()->environment('production') && in_array(config('mail.default'), ['log', 'array', 'failover'], true)) {
            throw new \RuntimeException('Configura un transporte de correo real para producción.');
        }
    }

    private function coincide(string $password, string $hash): bool
    {
        try {
            return Hash::check($password, $hash);
        } catch (\RuntimeException) {
            return false;
        }
    }
}
