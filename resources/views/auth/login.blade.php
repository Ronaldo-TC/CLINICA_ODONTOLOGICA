<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#073f59">
    <title>Iniciar sesión · Clínica Odontológica UPEA</title>

    <link rel="icon" type="image/png" href="{{ asset('images/login/logo-icon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/login/logo-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/login-reference.css') }}">
    <script src="{{ asset('js/login.js') }}" defer></script>
</head>

<body>
    <main class="login-page">
        <picture class="login-background" aria-hidden="true">
            <source media="(max-width: 900px)" srcset="{{ asset('images/login/fondo-movil.webp') }}" type="image/webp">
            <source media="(max-width: 900px)" srcset="{{ asset('images/login/fondo-movil.png') }}" type="image/png">
            <source srcset="{{ asset('images/login/fondo-pc.webp') }}" type="image/webp">
            <img src="{{ asset('images/login/fondo-pc.png') }}" alt="" width="1672" height="941" fetchpriority="high">
        </picture>

        <div class="login-shade" aria-hidden="true"></div>
        <div class="decorative-ring" aria-hidden="true"></div>
        <div class="decorative-wave" aria-hidden="true"></div>

        <header class="site-brand" aria-label="Clínica Odontológica UPEA">
            <picture class="brand-emblem">
                <source srcset="{{ asset('images/login/logo-compacto.webp') }}" type="image/webp">
                <img src="{{ asset('images/login/logo.png') }}" alt="Emblema de la Carrera de Odontología UPEA" width="64" height="64">
            </picture>
            <div class="brand-name">
                <strong>Clínica Odontológica</strong>
                <span>UPEA · U-TIC</span>
            </div>
        </header>

        <section class="login-presentation" aria-labelledby="presentation-title">
            <p class="presentation-kicker"><span aria-hidden="true"></span>Plataforma clínica universitaria</p>
            <h1 id="presentation-title">Gestión clínica que acompaña <em>cada sonrisa.</em></h1>
            <p class="presentation-description">Un entorno integrado para organizar la atención del paciente, el seguimiento clínico y la formación académica.</p>

            <ul class="service-list" aria-label="Áreas principales del sistema">
                <li class="service-item">
                    <span class="service-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="7" r="3"/><path d="M3 21v-3a6 6 0 0 1 12 0v3M17 6a3 3 0 0 1 0 6M21 21v-3a6 6 0 0 0-3-5"/></svg></span>
                    <span>Admisión de pacientes</span>
                </li>
                <li class="service-item">
                    <span class="service-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg></span>
                    <span>Seguimiento clínico</span>
                </li>
                <li class="service-item">
                    <span class="service-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m3 9 9-5 9 5-9 5-9-5ZM6 11v6c4 3 8 3 12 0v-6M21 9v8"/></svg></span>
                    <span>Gestión académica</span>
                </li>
            </ul>
        </section>

        <aside class="login-card" aria-labelledby="login-title">
            <div class="card-brand" aria-hidden="true">
                <picture class="card-emblem">
                    <source srcset="{{ asset('images/login/logo-compacto.webp') }}" type="image/webp">
                    <img src="{{ asset('images/login/logo.png') }}" alt="" width="58" height="58">
                </picture>
                <div class="card-brand-name">
                    <strong>Clínica Odontológica</strong>
                    <span>UPEA · U-TIC</span>
                </div>
            </div>

            <header class="card-heading">
                <p class="secure-label">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg>
                    Acceso institucional seguro
                </p>
                <h2 id="login-title">Iniciar sesión</h2>
                <p>Ingresa tus credenciales para acceder al sistema clínico.</p>
            </header>

            <div id="globalAlert" class="form-alert {{ $errors->any() ? 'is-danger' : '' }}" role="alert" aria-live="polite" @if(! $errors->any()) hidden @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
                <span data-alert-message>{{ $errors->first() }}</span>
            </div>

            <form id="loginForm" method="POST" action="{{ route('auth.login.post') }}" novalidate>
                @csrf

                <div class="form-field">
                    <label for="nombre_usuario">Usuario institucional</label>
                    <div class="control-shell">
                        <svg class="control-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                        <input id="nombre_usuario" name="nombre_usuario" type="text" value="{{ old('nombre_usuario') }}" placeholder="Ej. usuario.apellido" autocomplete="username" spellcheck="false" autocapitalize="none" required autofocus aria-describedby="error-nombre_usuario" @if($errors->has('nombre_usuario')) aria-invalid="true" @endif>
                    </div>
                    <span class="field-message {{ $errors->has('nombre_usuario') ? 'is-visible' : '' }}" id="error-nombre_usuario" data-error="nombre_usuario">{{ $errors->first('nombre_usuario') }}</span>
                </div>

                <div class="form-field">
                    <label for="contrasena">Contraseña</label>
                    <div class="control-shell">
                        <svg class="control-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                        <input id="contrasena" name="contrasena" type="password" placeholder="Ingresa tu contraseña" autocomplete="current-password" required aria-describedby="error-contrasena caps-warning" @if($errors->has('contrasena')) aria-invalid="true" @endif>
                        <button type="button" class="password-toggle" aria-label="Mostrar contraseña" aria-pressed="false">
                            <svg data-eye="closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 3l18 18M10.6 10.7a2 2 0 0 0 2.7 2.7M9.9 4.2A10.9 10.9 0 0 1 12 4c7 0 10 8 10 8a15.7 15.7 0 0 1-2 3.1M6.6 6.7A16.8 16.8 0 0 0 2 12s3 8 10 8a10.2 10.2 0 0 0 5.3-1.5"/></svg>
                            <svg data-eye="open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3-8 10-8 10 8 10 8-3 8-10 8S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    <span class="field-message {{ $errors->has('contrasena') ? 'is-visible' : '' }}" id="error-contrasena" data-error="contrasena">{{ $errors->first('contrasena') }}</span>
                    <span class="caps-message" id="caps-warning">Bloq Mayús está activado.</span>
                </div>

                <button type="submit" id="btnLogin" class="login-button">
                    <span class="button-spinner" aria-hidden="true"></span>
                    <span data-button-label>Iniciar sesión</span>
                    <svg class="button-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </button>
            </form>

            <div class="support-note">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                <p>Acceso exclusivo para personal autorizado. Si tienes inconvenientes, comunícate con administración.</p>
            </div>

            <footer class="card-footer">
                <span><strong>UPEA</strong> · Carrera de Odontología</span>
                <span>U-TIC © {{ now()->year }}</span>
            </footer>
        </aside>

        <footer class="screen-footer">
            <span class="system-status"><i aria-hidden="true"></i> Sistema institucional protegido</span>
            <span>Odontología acreditada</span>
        </footer>
    </main>
</body>

</html>
