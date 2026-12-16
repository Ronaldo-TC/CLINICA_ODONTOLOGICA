<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="referrer" content="no-referrer"><title>Seguridad de cuenta · Clínica Odontológica UPEA</title><link rel="stylesheet" href="{{ asset('css/recovery.css') }}"></head>
<body class="recovery-page"><main class="recovery-card">
    <header class="recovery-brand"><img src="{{ asset('images/login/logo-icon.png') }}" alt="" width="48" height="48"><div><strong>Clínica Odontológica</strong><small>UPEA · Seguridad de cuenta</small></div></header>
    <div class="recovery-symbol" aria-hidden="true"><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V6a4 4 0 0 1 8 0v4m-4 5v3"/></svg></div>
    <h1>{{ $modo === 'solicitar' ? 'Recupera tu cuenta' : 'Crea una contraseña nueva' }}</h1>
    <p class="intro">{{ $modo === 'solicitar' ? 'Ingresa el correo electrónico verificado en tu perfil. Te enviaremos instrucciones para recuperar el acceso.' : 'Elige una contraseña segura. Por protección, se cerrarán tus sesiones anteriores.' }}</p>
    @if(session('status'))<div class="notice success" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="notice error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <form method="POST" action="{{ $modo === 'solicitar' ? route('password.email') : route('password.update') }}">
        @csrf
        @if($modo === 'restablecer')<input type="hidden" name="token" value="{{ $token }}">@endif
        <label for="email">Correo electrónico</label><input id="email" name="email" type="email" autocomplete="email" maxlength="254" required value="{{ old('email', $email ?? '') }}">
        @if($modo === 'restablecer')
        <label for="password">Nueva contraseña</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>
        <small>12 caracteres como mínimo, con mayúscula, minúscula y número.</small>
        <label for="password_confirmation">Confirma la contraseña</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>
        @endif
        <button type="submit">{{ $modo === 'solicitar' ? 'Enviar enlace de recuperación' : 'Restablecer contraseña' }}</button>
    </form>
    @if($modo === 'restablecer')<a href="{{ route('password.request') }}">Solicitar otro enlace</a>@endif
    <a class="back" href="{{ route('auth.login') }}">← Volver al inicio de sesión</a>
    <footer>¿No tienes un correo verificado? Contacta con administración de la clínica.</footer>
</main></body></html>
