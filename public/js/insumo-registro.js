(() => {
    'use strict';
    const form = document.getElementById('formInsumo');
    if (!form) return;
    const modal = document.getElementById('modalInsumo');
    const titulo = document.getElementById('modalInsumoTitulo');
    const id = document.getElementById('formInsumoId');
    const method = document.getElementById('formMethod');
    const clinica = document.getElementById('clinica_id');
    const tratamientos = document.getElementById('insumo-tratamiento-list');
    const actuales = document.getElementById('insumo-tratamientos-actuales');
    const guardar = document.getElementById('btnGuardarInsumo');
    const guardarTexto = document.getElementById('btnGuardarInsumoText');
    const errorBox = document.getElementById('formInsumoError');
    const errorTexto = document.getElementById('formInsumoErrorText');
    let asignados = [];
    let requestSequence = 0;
    let cargando = false;
    let guardando = false;

    function tratamientosSeleccionados() {
        return [...tratamientos.querySelectorAll('input[name="tratamiento_ids[]"]:checked')];
    }

    function actualizarConteoTratamientos() {
        const total = tratamientosSeleccionados().length;
        actuales.textContent = `${total} ${total === 1 ? 'seleccionado' : 'seleccionados'}`;
    }

    function deshabilitarTratamientos(deshabilitado) {
        tratamientos.classList.toggle('is-disabled', deshabilitado);
        tratamientos.setAttribute('aria-disabled', String(deshabilitado));
        tratamientos.querySelectorAll('input').forEach(input => {input.disabled = deshabilitado;});
    }

    function mostrarEstadoTratamientos(mensaje) {
        const estado = document.createElement('p');
        estado.className = 'insumo-treatment-empty';
        estado.textContent = mensaje;
        tratamientos.replaceChildren(estado);
        actualizarConteoTratamientos();
    }

    function actualizarGuardar() {
        guardar.disabled = guardando || cargando || !clinica.value || tratamientosSeleccionados().length === 0;
        guardarTexto.textContent = guardando ? 'Guardando...' : (id.value ? 'Actualizar Insumo' : 'Registrar Insumo');
    }

    function clearErrors() {
        form.querySelectorAll('[data-error-for]').forEach(element => {element.textContent = '';});
        form.querySelectorAll('.form-control, .insumo-treatment-list').forEach(element => {
            element.classList.remove('is-invalid');
            element.removeAttribute('aria-invalid');
        });
        errorBox.style.display = 'none';
    }

    function mostrarErrores(errors, message = 'Corrige los errores marcados en rojo.') {
        Object.entries(errors).forEach(([field, messages]) => {
            const baseField = field.replace(/\.\d+$/, '');
            const element = form.querySelector(`[data-error-for="${baseField}"]`);
            if (element) element.textContent = Array.isArray(messages) ? messages[0] : messages;
            const control = form.querySelector(`[name="${baseField}"], [name="${baseField}[]"]`)
                ?? (baseField === 'tratamiento_ids' ? tratamientos : null);
            control?.classList.add('is-invalid');
            control?.setAttribute('aria-invalid', 'true');
        });
        errorTexto.textContent = message;
        errorBox.style.display = 'flex';
    }

    async function cargarTratamientos(selected = []) {
        const sequence = ++requestSequence;
        const clinicaId = clinica.value;
        const seleccionados = new Set(selected.map(value => String(value)));
        mostrarEstadoTratamientos(clinicaId ? 'Cargando tratamientos...' : 'Primero seleccione una clínica.');
        deshabilitarTratamientos(true);
        cargando = Boolean(clinicaId);
        actualizarGuardar();
        if (!clinicaId) return;
        try {
            const response = await fetch(form.dataset.tratamientos.replace('__CLINICA__', encodeURIComponent(clinicaId)), {
                headers: {Accept: 'application/json'}, credentials: 'same-origin',
            });
            const result = await response.json();
            if (sequence !== requestSequence) return;
            if (!response.ok) throw new Error(result.message || 'No se pudieron cargar los tratamientos.');
            if (!result.length) {
                mostrarEstadoTratamientos('Esta clínica no tiene tratamientos registrados.');

                return;
            }

            const opciones = result.map(item => {
                const opcion = document.createElement('label');
                opcion.className = 'insumo-treatment-option';
                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.name = 'tratamiento_ids[]';
                checkbox.value = item.id;
                checkbox.checked = seleccionados.has(String(item.id));
                const nombre = document.createElement('span');
                nombre.textContent = item.nombre;
                opcion.append(checkbox, nombre);

                return opcion;
            });
            tratamientos.replaceChildren(...opciones);
            deshabilitarTratamientos(false);
            actualizarConteoTratamientos();
        } catch (failure) {
            if (sequence !== requestSequence) return;
            mostrarEstadoTratamientos('No se pudieron cargar los tratamientos.');
            mostrarErrores({}, failure.message);
        } finally {
            if (sequence === requestSequence) {
                cargando = false;
                actualizarGuardar();
            }
        }
    }

    function openModal() {
        modal.classList.add('open');
        document.body.classList.add('modal-open');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        ++requestSequence;
        modal.classList.remove('open');
        document.body.classList.remove('modal-open');
        document.body.style.overflow = '';
    }

    function resetForm() {
        ++requestSequence;
        form.reset();
        id.value = '';
        method.value = 'POST';
        asignados = [];
        cargando = false;
        guardando = false;
        clinica.disabled = false;
        mostrarEstadoTratamientos('Primero seleccione una clínica.');
        deshabilitarTratamientos(true);
        clearErrors();
        actualizarGuardar();
    }

    document.getElementById('btnNuevoInsumo')?.addEventListener('click', () => {
        resetForm();
        titulo.textContent = 'Nuevo Insumo';
        openModal();
    });
    clinica.addEventListener('change', () => {
        clearErrors();
        return cargarTratamientos();
    });
    tratamientos.addEventListener('change', () => {
        clearErrors();
        actualizarConteoTratamientos();
        actualizarGuardar();
    });
    modal.addEventListener('click', event => {
        if (event.target === modal || event.target.closest('[data-modal-close]')) closeModal();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && modal.classList.contains('open')) closeModal();
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (guardar.disabled || !form.reportValidity()) return;
        clearErrors();
        const sequence = requestSequence;
        const isEdit = Boolean(id.value);
        const formData = new FormData(form);
        if (isEdit) formData.set('_method', 'PUT');
        const url = isEdit ? form.dataset.update.replace('__INSUMO__', encodeURIComponent(id.value)) : form.dataset.store;
        guardando = true;
        clinica.disabled = true;
        deshabilitarTratamientos(true);
        actualizarGuardar();
        try {
            const response = await fetch(url, {
                method: 'POST', headers: {
                    'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value,
                    Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest',
                }, body: formData, credentials: 'same-origin',
            });
            const result = await response.json();
            if (sequence !== requestSequence) return;
            if (!response.ok || !result.success) {
                mostrarErrores(result.errors || {}, result.message || 'No se pudo guardar el insumo.');
                return;
            }
            closeModal();
            window.InsumosLista?.toast('success', result.message || 'Insumo guardado.');
            window.dispatchEvent(new Event('insumo:guardado'));
        } catch (failure) {
            if (sequence === requestSequence) mostrarErrores({}, failure.message || 'No se pudo guardar el insumo.');
        } finally {
            if (sequence === requestSequence) {
                guardando = false;
                clinica.disabled = false;
                deshabilitarTratamientos(false);
                actualizarGuardar();
            }
        }
    });

    window.InsumosModal = {
        async abrirEdicion(data) {
            resetForm();
            const registro = data.registro ?? data;
            titulo.textContent = 'Editar Insumo';
            method.value = 'PUT';
            id.value = registro.id;
            for (const field of ['nombre', 'cantidad_numerica', 'cantidad', 'stock_minimo']) {
                form.elements.namedItem(field).value = registro[field] ?? '';
            }
            asignados = data.tratamientosAsignados ?? registro.tratamientos ?? [];
            clinica.value = String(registro.clinica_id ?? '');
            openModal();
            await cargarTratamientos(asignados.map(item => item.id));
        },
    };
})();
