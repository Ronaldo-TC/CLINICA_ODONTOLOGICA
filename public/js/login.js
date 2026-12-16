(() => {
    'use strict';

    const form = document.getElementById('loginForm');

    if (!form) {
        return;
    }

    const alertElement = document.getElementById('globalAlert');
    const alertMessage = alertElement?.querySelector('[data-alert-message]');
    const submitButton = document.getElementById('btnLogin');
    const submitLabel = submitButton?.querySelector('[data-button-label]');
    const passwordInput = document.getElementById('contrasena');
    const passwordToggle = document.querySelector('.password-toggle');
    const capsWarning = document.getElementById('caps-warning');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    let redirecting = false;

    const showAlert = (type, message) => {
        if (!alertElement || !alertMessage) {
            return;
        }

        alertElement.hidden = false;
        alertElement.className = `form-alert ${type === 'success' ? 'is-success' : 'is-danger'}`;
        alertMessage.textContent = message;
    };

    const clearAlert = () => {
        if (!alertElement || !alertMessage) {
            return;
        }

        alertElement.hidden = true;
        alertMessage.textContent = '';
    };

    const clearFieldErrors = () => {
        form.querySelectorAll('[data-error]').forEach((element) => {
            element.textContent = '';
            element.classList.remove('is-visible');
        });

        form.querySelectorAll('input').forEach((input) => input.removeAttribute('aria-invalid'));
    };

    const renderErrors = (errors) => {
        let firstInvalidInput = null;

        Object.entries(errors ?? {}).forEach(([field, messages]) => {
            const errorElement = form.querySelector(`[data-error="${field}"]`);
            const input = form.querySelector(`[name="${field}"]`);
            const message = Array.isArray(messages) ? messages[0] : messages;

            if (errorElement) {
                errorElement.textContent = message;
                errorElement.classList.add('is-visible');
            }

            if (input) {
                input.setAttribute('aria-invalid', 'true');
                firstInvalidInput ??= input;
            }
        });

        firstInvalidInput?.focus();
    };

    const validateRequiredFields = () => {
        const errors = {};
        const username = form.elements.namedItem('nombre_usuario');
        const password = form.elements.namedItem('contrasena');

        if (!username?.value.trim()) {
            errors.nombre_usuario = ['Ingresa tu usuario institucional.'];
        }

        if (!password?.value) {
            errors.contrasena = ['Ingresa tu contraseña.'];
        }

        return errors;
    };

    const setLoading = (loading) => {
        if (!submitButton) {
            return;
        }

        submitButton.disabled = loading;
        submitButton.classList.toggle('is-loading', loading);
        form.setAttribute('aria-busy', String(loading));

        if (submitLabel) {
            submitLabel.textContent = loading ? 'Verificando…' : 'Iniciar sesión';
        }
    };

    passwordToggle?.addEventListener('click', () => {
        if (!passwordInput) {
            return;
        }

        const willShow = passwordInput.type === 'password';
        passwordInput.type = willShow ? 'text' : 'password';
        passwordToggle.setAttribute('aria-pressed', String(willShow));
        passwordToggle.setAttribute('aria-label', willShow ? 'Ocultar contraseña' : 'Mostrar contraseña');
        passwordInput.focus({ preventScroll: true });
    });

    const updateCapsLock = (event) => {
        capsWarning?.classList.toggle('is-visible', event.getModifierState?.('CapsLock') === true);
    };

    passwordInput?.addEventListener('keydown', updateCapsLock);
    passwordInput?.addEventListener('keyup', updateCapsLock);
    passwordInput?.addEventListener('blur', () => capsWarning?.classList.remove('is-visible'));

    form.querySelectorAll('input').forEach((input) => {
        input.addEventListener('input', () => {
            const errorElement = form.querySelector(`[data-error="${input.name}"]`);

            if (errorElement) {
                errorElement.textContent = '';
                errorElement.classList.remove('is-visible');
            }

            input.removeAttribute('aria-invalid');
            clearAlert();
        });
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearAlert();
        clearFieldErrors();

        const clientErrors = validateRequiredFields();

        if (Object.keys(clientErrors).length > 0) {
            renderErrors(clientErrors);
            showAlert('error', 'Completa los campos requeridos para continuar.');
            return;
        }

        redirecting = false;
        setLoading(true);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: new FormData(form),
            });
            const contentType = response.headers.get('content-type') ?? '';
            const data = contentType.includes('application/json')
                ? await response.json().catch(() => ({}))
                : { success: false, message: 'El servidor devolvió una respuesta no válida.' };

            if (response.ok && data.success) {
                redirecting = true;
                showAlert('success', data.message ?? 'Acceso correcto. Redirigiendo…');

                if (submitLabel) {
                    submitLabel.textContent = 'Acceso correcto';
                }

                window.setTimeout(() => window.location.assign(data.redirect ?? '/'), 350);
                return;
            }

            if (response.status === 422 && data.errors) {
                renderErrors(data.errors);
            }

            showAlert('error', data.message ?? 'No fue posible iniciar sesión. Revisa tus datos.');
        } catch (error) {
            showAlert('error', 'No pudimos conectar con el servidor. Verifica tu conexión e intenta nuevamente.');
            console.error(error);
        } finally {
            if (!redirecting) {
                setLoading(false);
            }
        }
    });
})();
