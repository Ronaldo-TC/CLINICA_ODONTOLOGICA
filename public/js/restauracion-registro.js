(() => {
    'use strict';

    const forms = document.querySelectorAll(
        'form[data-restauracion-verificar][data-restauracion-ejecutar]'
    );

    forms.forEach(form => {
        const fieldNames = (form.dataset.restauracionCampos || '')
            .split(',')
            .map(field => field.trim())
            .filter(Boolean);
        const fields = fieldNames
            .map(field => form.elements.namedItem(field))
            .filter(field => field instanceof HTMLElement);
        const primaryName = form.dataset.restauracionError || fieldNames.at(-1);
        const primaryField = form.elements.namedItem(primaryName);
        const idField = form.elements.namedItem(form.dataset.restauracionId || 'id');

        if (!fields.length || !(primaryField instanceof HTMLElement)) {
            return;
        }

        const errorElement = form.querySelector(`[data-error-for="${primaryName}"]`);
        const statusElement = document.createElement('div');
        const statusText = document.createElement('span');
        const restoreButton = document.createElement('button');
        let debounceTimer;
        let controller;
        let blockingStatus = null;

        statusElement.className = 'alert alert-warning';
        statusElement.dataset.restauracionEstado = '';
        statusElement.style.display = 'none';
        statusElement.style.marginTop = '.65rem';
        statusElement.style.alignItems = 'center';
        statusElement.style.justifyContent = 'space-between';
        statusElement.style.gap = '.75rem';
        statusElement.setAttribute('role', 'status');

        restoreButton.type = 'button';
        restoreButton.className = 'btn btn-sm btn-secondary';
        restoreButton.textContent = 'Restaurar';
        statusElement.append(statusText, restoreButton);
        primaryField.closest('.form-group')?.append(statusElement);

        function identityData() {
            const data = new FormData();

            fieldNames.forEach(fieldName => {
                const field = form.elements.namedItem(fieldName);
                data.set(fieldName, String(field?.value || '').trim());
            });

            return data;
        }

        function hasCompleteIdentity() {
            return fields.every(field => String(field.value || '').trim() !== '');
        }

        function isEditing() {
            return Boolean(String(idField?.value || '').trim());
        }

        function clearFieldMessage() {
            primaryField.setCustomValidity('');
            primaryField.classList.remove('is-invalid');

            if (errorElement?.dataset.restauracionError === 'true') {
                errorElement.textContent = '';
                delete errorElement.dataset.restauracionError;
            }
        }

        function clearStatus() {
            blockingStatus = null;
            clearFieldMessage();
            statusElement.style.display = 'none';
            statusElement.dataset.restauracionEstado = '';
            statusText.textContent = '';
            restoreButton.disabled = false;
            restoreButton.textContent = 'Restaurar';
        }

        function showFieldMessage(message) {
            primaryField.setCustomValidity(message);
            primaryField.classList.add('is-invalid');

            if (errorElement) {
                errorElement.textContent = message;
                errorElement.dataset.restauracionError = 'true';
            }
        }

        function showResult(result) {
            clearStatus();

            if (result.status === 'active') {
                blockingStatus = 'active';
                showFieldMessage(result.message || 'Ya existe un registro activo con estos datos.');
                return;
            }

            if (result.status === 'deleted') {
                blockingStatus = 'deleted';
                showFieldMessage('Este registro está eliminado. Restáuralo o cambia los datos.');
                statusText.textContent = result.message || 'Este registro está eliminado. ¿Quieres restaurarlo?';
                statusElement.dataset.restauracionEstado = 'deleted';
                statusElement.style.display = 'flex';
            }
        }

        async function checkIdentity() {
            if (isEditing() || !hasCompleteIdentity()) {
                clearStatus();
                return;
            }

            controller?.abort();
            controller = new AbortController();

            try {
                const response = await fetch(form.dataset.restauracionVerificar, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': window.csrfToken || form.querySelector('[name="_token"]')?.value || '',
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: identityData(),
                    credentials: 'same-origin',
                    signal: controller.signal,
                });
                const result = await response.json();

                if (!response.ok) {
                    clearStatus();
                    return;
                }

                showResult(result);
            } catch (error) {
                if (error.name !== 'AbortError') {
                    clearStatus();
                }
            }
        }

        function scheduleCheck() {
            window.clearTimeout(debounceTimer);
            controller?.abort();
            clearStatus();

            if (isEditing() || !hasCompleteIdentity()) {
                return;
            }

            debounceTimer = window.setTimeout(checkIdentity, 400);
        }

        fields.forEach(field => {
            field.addEventListener('input', scheduleCheck);
            field.addEventListener('change', scheduleCheck);
            field.addEventListener('blur', () => {
                if (hasCompleteIdentity() && !isEditing()) {
                    window.clearTimeout(debounceTimer);
                    checkIdentity();
                }
            });
        });

        form.addEventListener('reset', () => {
            window.clearTimeout(debounceTimer);
            controller?.abort();
            window.setTimeout(clearStatus);
        });

        form.addEventListener('submit', event => {
            if (!blockingStatus || isEditing()) {
                return;
            }

            event.preventDefault();
            event.stopImmediatePropagation();
            primaryField.reportValidity();
        }, true);

        restoreButton.addEventListener('click', async () => {
            if (blockingStatus !== 'deleted' || restoreButton.disabled) {
                return;
            }

            restoreButton.disabled = true;
            restoreButton.textContent = 'Restaurando...';

            try {
                const response = await fetch(form.dataset.restauracionEjecutar, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': window.csrfToken || form.querySelector('[name="_token"]')?.value || '',
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: identityData(),
                    credentials: 'same-origin',
                });
                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'No se pudo restaurar el registro.');
                }

                clearStatus();
                form.closest('.modal-backdrop')?.querySelector('[data-modal-close]')?.click();
                window.mostrarToast?.('success', result.message || 'Registro restaurado correctamente.');

                if (form.dataset.restauracionEvento) {
                    window.dispatchEvent(new CustomEvent(form.dataset.restauracionEvento, {
                        detail: {id: result.id, restored: true},
                    }));
                }
            } catch (error) {
                restoreButton.disabled = false;
                restoreButton.textContent = 'Restaurar';
                window.mostrarToast?.('error', error.message || 'No se pudo restaurar el registro.');
            }
        });
    });
})();
