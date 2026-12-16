<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f766e">
    <link rel="icon" type="image/png" href="{{ asset('images/login/logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/login/logo.png') }}">
    <title>@yield('title', 'Panel') · Clínica Odontológica UPEA</title>

    {{-- ============================================================
         PERMISOS Y ROLES DEL USUARIO → disponibles en JavaScript
         ============================================================ --}}
    @auth
    <meta name="user-permissions" content="{{ auth()->user()->getAllPermissions()->pluck('name')->implode(',') }}">
    <meta name="user-roles" content="{{ auth()->user()->getRoleNames()->implode(',') }}">
    <meta name="user-id" content="{{ auth()->id() }}">
    <meta name="user-name" content="{{ auth()->user()->nombre_completo }}">
    @endauth

    {{-- ============================================================
         TEMA (claro/oscuro) — se aplica antes de pintar para evitar flash
         ============================================================ --}}
    <script>
        (() => {
            const root = document.documentElement;
            try {
                const savedTheme = localStorage.getItem('upea-theme');
                root.dataset.theme = ['light', 'dark'].includes(savedTheme) ?
                    savedTheme :
                    (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            } catch {
                root.dataset.theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
        })();
    </script>

    {{-- ============================================================
         HELPERS GLOBALES JS: window.can() / window.hasRole()
         ============================================================ --}}
    <script>
        (() => {
            const permsMeta = document.querySelector('meta[name="user-permissions"]');
            const rolesMeta = document.querySelector('meta[name="user-roles"]');

            window.userPermissions = (permsMeta?.content || '').split(',').map(s => s.trim()).filter(Boolean);
            window.userRoles = (rolesMeta?.content || '').split(',').map(s => s.trim()).filter(Boolean);

            /** ¿El usuario tiene el permiso?  ej: can('pacientes.crear') */
            window.can = (perm) => window.userPermissions.includes(perm);

            /** ¿El usuario tiene el rol?  ej: hasRole('admin') */
            window.hasRole = (role) => window.userRoles.includes(role);

            /** ¿Tiene al menos uno de estos roles?  ej: hasAnyRole(['admin','subadmin']) */
            window.hasAnyRole = (roles) => roles.some(r => window.userRoles.includes(r));

            /** ¿Tiene al menos uno de estos permisos? */
            window.canAny = (perms) => perms.some(p => window.userPermissions.includes(p));
        })();
    </script>

    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">

    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @include('layouts.partials.modal-aprobar-plan-clinico-styles')
    <script type="module" src="{{ asset('js/app.js') }}"></script>
    @stack('styles')
</head>

<body @class(['layout-embedded'=> $embeddedLayout ?? false])>
    <div class="app">
        @unless($embeddedLayout ?? false)
        @include('layouts.partials.sidebar')

        {{-- Mantener el fondo dentro del contexto de apilamiento del sidebar. --}}
        <div class="sidebar-backdrop" id="sidebarBackdrop" hidden></div>
        @endunless

        <div class="main-wrapper">
            @unless($embeddedLayout ?? false)
            @include('layouts.partials.topbar')
            @endunless

            <main class="content">
                {{-- Mensajes flash --}}
                @if (session('success'))
                <div class="alert alert-success alert-auto-close" role="alert">
                    <span class="alert-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M20 6L9 17l-5-5" />
                        </svg>
                    </span>
                    <span>{{ session('success') }}</span>
                </div>
                @endif

                @if (session('error'))
                <div class="alert alert-danger" role="alert">
                    <span class="alert-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="10" />
                            <line x1="12" y1="8" x2="12" y2="12" />
                            <line x1="12" y1="16" x2="12.01" y2="16" />
                        </svg>
                    </span>
                    <span>{{ session('error') }}</span>
                </div>
                @endif

                @if (session('warning'))
                <div class="alert alert-warning" role="alert">
                    <span class="alert-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                            <line x1="12" y1="9" x2="12" y2="13" />
                            <line x1="12" y1="17" x2="12.01" y2="17" />
                        </svg>
                    </span>
                    <span>{{ session('warning') }}</span>
                </div>
                @endif

                @if (session('info'))
                <div class="alert alert-info" role="alert">
                    <span class="alert-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="10" />
                            <line x1="12" y1="16" x2="12" y2="12" />
                            <line x1="12" y1="8" x2="12.01" y2="8" />
                        </svg>
                    </span>
                    <span>{{ session('info') }}</span>
                </div>
                @endif

                @yield('content')
            </main>

            @unless($embeddedLayout ?? false)
            <footer class="system-footer">
                &copy; {{ date('Y') }} Universidad Pública de El Alto - UTIC | Todos los derechos reservados | Desarrollado por Ronaldo TC
            </footer>
            @endunless
        </div>

    </div>

    {{-- ============================================================
         HELPER GLOBAL: window.Modal
         Permite abrir/cerrar ventanas modales dinámicas desde JS
         ============================================================ --}}
    <script>
        window.Modal = (() => {
            let modalCount = 0;

            function open({
                title,
                body,
                footer,
                size = 'md',
                onClose,
                onOpen
            } = {}) {
                const previousFocus = document.activeElement;
                const titleId = `modal-dynamic-title-${++modalCount}`;
                const backdrop = document.createElement('div');
                backdrop.className = 'modal-dynamic-backdrop';
                backdrop.innerHTML = `
                    <div class="modal-dynamic modal-dynamic--${size}" role="dialog" aria-modal="true" aria-labelledby="${titleId}">
                        <div class="modal-dynamic__header">
                            <h3 class="modal-dynamic__title" id="${titleId}"></h3>
                            <button type="button" class="modal-close" aria-label="Cerrar">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <div class="modal-dynamic__body"></div>
                        <div class="modal-dynamic__footer"></div>
                    </div>`;

                backdrop.querySelector('.modal-dynamic__title').textContent = title || '';

                const bodyEl = backdrop.querySelector('.modal-dynamic__body');
                if (typeof body === 'string') bodyEl.innerHTML = body;
                else if (body instanceof Node) bodyEl.appendChild(body);

                const footerEl = backdrop.querySelector('.modal-dynamic__footer');
                if (typeof footer === 'string') footerEl.innerHTML = footer;
                else if (footer instanceof Node) footerEl.appendChild(footer);

                let isClosing = false;

                function close() {
                    if (isClosing) return;
                    isClosing = true;
                    backdrop.querySelectorAll('button').forEach(button => button.disabled = true);
                    document.removeEventListener('keydown', handleKeydown, true);
                    backdrop.querySelector('.modal-dynamic').classList.add('is-closing');
                    setTimeout(() => {
                        backdrop.remove();
                        if (!document.querySelector('.modal-dynamic-backdrop')) {
                            document.body.classList.remove('has-modal');
                        }
                        if (previousFocus?.isConnected) previousFocus.focus();
                        onClose?.();
                    }, 180);
                }

                backdrop.querySelector('.modal-close').addEventListener('click', close);
                backdrop.addEventListener('click', (e) => {
                    if (e.target === backdrop) close();
                });

                function handleKeydown(e) {
                    const modals = document.querySelectorAll('.modal-dynamic-backdrop');
                    if (modals[modals.length - 1] !== backdrop) return;
                    if (e.key === 'Escape') {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        close();
                    } else if (e.key === 'Tab') {
                        const focusable = [...backdrop.querySelectorAll('button, a[href], input, select, textarea, [tabindex="0"]')]
                            .filter(element => !element.disabled && element.getClientRects().length);
                        const first = focusable[0];
                        const last = focusable[focusable.length - 1];
                        if (e.shiftKey && document.activeElement === first) {
                            e.preventDefault();
                            last?.focus();
                        } else if (!e.shiftKey && document.activeElement === last) {
                            e.preventDefault();
                            first?.focus();
                        }
                    }
                }

                document.addEventListener('keydown', handleKeydown, true);

                document.body.appendChild(backdrop);
                document.body.classList.add('has-modal');
                backdrop.querySelector('.modal-close').focus();
                onOpen?.(backdrop);
                return {
                    close,
                    root: backdrop
                };
            }

            /* Confirm dialog estilizado */
            function confirm({
                title = '¿Estás seguro?',
                text = '',
                record = '',
                confirmText = 'Confirmar',
                cancelText = 'Cancelar',
                variant = 'warning'
            } = {}) {
                return new Promise((resolve) => {
                    const m = open({
                        title,
                        size: 'sm',
                        body: `<div class="confirm-dialog">
                            <div class="confirm-dialog__icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                            </div>
                            <div class="confirm-dialog__record" hidden></div>
                            <div class="confirm-dialog__text"></div>
                        </div>`,
                        footer: `
                            <button type="button" class="btn btn-secondary" data-cancel></button>
                            <button type="button" class="btn" data-confirm></button>
                        `,
                        onClose: () => resolve(false),
                    });
                    const dialog = m.root.querySelector('.modal-dynamic');
                    const description = m.root.querySelector('.confirm-dialog__text');
                    const recordElement = m.root.querySelector('.confirm-dialog__record');
                    const cancelButton = m.root.querySelector('[data-cancel]');
                    const confirmButton = m.root.querySelector('[data-confirm]');
                    const safeVariant = ['danger', 'success', 'warning'].includes(variant) ? variant : 'warning';
                    dialog.classList.add('modal-dynamic--confirm');
                    m.root.querySelector('.confirm-dialog').classList.add(`confirm-dialog--${safeVariant}`);
                    description.textContent = text;
                    description.id = `${dialog.getAttribute('aria-labelledby')}-description`;
                    dialog.setAttribute('aria-describedby', description.id);
                    recordElement.textContent = record;
                    recordElement.hidden = !record;
                    cancelButton.textContent = cancelText;
                    confirmButton.textContent = confirmText;
                    confirmButton.classList.add(`btn-${safeVariant === 'danger' ? 'danger' : safeVariant === 'success' ? 'primary' : 'warning'}`);
                    if (safeVariant === 'danger') {
                        m.root.querySelector('.confirm-dialog__icon svg').innerHTML = '<path d="M3 6h18M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M5 6l1 14a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1l1-14M10 10v7M14 10v7"/>';
                    } else if (safeVariant === 'success') {
                        m.root.querySelector('.confirm-dialog__icon svg').innerHTML = '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>';
                    }
                    cancelButton.focus();
                    m.root.querySelector('[data-cancel]').addEventListener('click', () => m.close());
                    m.root.querySelector('[data-confirm]').addEventListener('click', () => {
                        confirmButton.disabled = true;
                        resolve(true);
                        m.close();
                    });
                });
            }

            return {
                open,
                confirm
            };
        })();
    </script>

    @include('layouts.partials.scripts')
    <script src="{{ asset('js/restauracion-registro.js') }}"></script>
    @stack('scripts')
</body>

</html>
