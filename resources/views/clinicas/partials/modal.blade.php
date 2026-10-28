<div class="modal-backdrop" id="modalClinica">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalClinicaTitulo">
        <form id="formClinica" novalidate
            data-restauracion-verificar="{{ route('clinicas.verificar-restauracion') }}"
            data-restauracion-ejecutar="{{ route('clinicas.restaurar') }}"
            data-restauracion-campos="especialidad"
            data-restauracion-error="especialidad"
            data-restauracion-id="clinica_id"
            data-restauracion-evento="clinica:guardada">
            @csrf
            <input type="hidden" name="_method" id="formClinicaMethod" value="POST">
            <input type="hidden" name="clinica_id" id="formClinicaId" value="">

            <div class="modal-header">
                <h3 id="modalClinicaTitulo">Nueva Clínica</h3>
                <button type="button" class="modal-close" data-modal-close aria-label="Cerrar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </button>
            </div>

            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label for="clinica-modulo">Módulo <span class="req">*</span></label>
                        <input type="text" id="clinica-modulo" name="modulo"
                            class="form-control" required maxlength="200"
                            placeholder="Ej: Clínicas Básicas"
                            list="modulosList">
                        <datalist id="modulosList">
                            <option>Admisión</option>
                            <option>Clínicas Básicas</option>
                            <option>Clínicas Quirúrgicas</option>
                            <option>Clínicas Integrales</option>
                            <option>Clínicas de Rehabilitación</option>
                            <option>Servicios de Apoyo</option>
                        </datalist>
                        <span class="form-error" data-error-for="modulo"></span>
                    </div>

                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label for="clinica-especialidad">Especialidad <span class="req">*</span></label>
                        <input type="text" id="clinica-especialidad" name="especialidad"
                            class="form-control" required maxlength="200"
                            placeholder="Ej: Endodoncia">
                        <span class="form-error" data-error-for="especialidad"></span>
                    </div>

                    <div class="form-group">
                        <label for="clinica-curso">Curso</label>
                        <input type="number" id="clinica-curso" name="curso"
                            class="form-control" min="-1" max="10"
                            placeholder="Ej: 3">
                        <small style="color:var(--muted); font-size:11px;">
                            -1 = sin curso específico.
                        </small>
                        <span class="form-error" data-error-for="curso"></span>
                    </div>
                </div>

                <div id="formClinicaError" class="alert alert-danger" style="display:none; margin-top:18px;">
                    <span class="alert-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10" />
                            <line x1="12" y1="8" x2="12" y2="12" />
                            <line x1="12" y1="16" x2="12.01" y2="16" />
                        </svg>
                    </span>
                    <span id="formClinicaErrorText">Corrige los errores.</span>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>
                    Cancelar
                </button>
                <button type="submit" class="btn btn-primary" id="btnGuardarClinica">
                    <span id="btnGuardarClinicaText">Guardar Clínica</span>
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    (() => {
        'use strict';

        const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

        const URLS = {
            store: @json(route('clinicas.store')),
            update: (id) => `/clinicas/${id}`,
        };

        const $modal = document.getElementById('modalClinica');
        const $form = document.getElementById('formClinica');
        const $titulo = document.getElementById('modalClinicaTitulo');
        const $id = document.getElementById('formClinicaId');
        const $btnGuard = document.getElementById('btnGuardarClinica');
        const $btnText = document.getElementById('btnGuardarClinicaText');
        const $errorBox = document.getElementById('formClinicaError');
        const $errorTxt = document.getElementById('formClinicaErrorText');

        window.ClinicaModal = {
            abrirCrear() {
                resetForm();
                $titulo.textContent = 'Nueva Clínica';
                $id.value = '';
                $btnText.textContent = 'Registrar Clínica';
                openModal();
            },

            abrirEdicion(data) {
                resetForm();
                $titulo.textContent = 'Editar Clínica';
                $id.value = data.id;
                $btnText.textContent = 'Actualizar Clínica';

                const c = data.registro || data;

                $form.modulo.value = c.modulo ?? '';
                $form.especialidad.value = c.especialidad ?? '';
                $form.curso.value = c.curso ?? -1;

                openModal();
            },

            cerrar() {
                closeModal();
            },
        };

        $form?.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearErrors();

            const id = $id.value;
            const isEdit = !!id;
            const url = isEdit ? URLS.update(id) : URLS.store;

            const formData = new FormData($form);
            if (isEdit) formData.set('_method', 'PUT');

            setLoading(true);

            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData,
                    credentials: 'same-origin',
                });

                const data = await res.json();

                if (res.status === 422) {
                    mostrarErrores(data.errors || {});
                    throw new Error(data.message || 'Revisa los campos.');
                }

                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'Error al guardar.');
                }

                closeModal();
                window.ClinicasLista?.toast('success', data.message || 'Guardado correctamente.');
                window.dispatchEvent(new Event('clinica:guardada'));
            } catch (err) {
                if (Object.keys(collectErrors()).length === 0) {
                    $errorTxt.textContent = err.message || 'Error inesperado.';
                    $errorBox.style.display = 'flex';
                }
            } finally {
                setLoading(false);
            }
        });

        function openModal() {
            $modal.classList.add('open');
            document.body.classList.add('modal-open');
            setTimeout(() => $form.modulo?.focus(), 100);
        }

        function closeModal() {
            $modal.classList.remove('open');
            document.body.classList.remove('modal-open');
        }

        function resetForm() {
            $form.reset();
            $id.value = '';
            clearErrors();
            $errorBox.style.display = 'none';
        }

        function clearErrors() {
            document.querySelectorAll('[data-error-for]').forEach((el) => el.textContent = '');
            $errorBox.style.display = 'none';
        }

        function mostrarErrores(errors) {
            Object.entries(errors).forEach(([field, messages]) => {
                const $err = document.querySelector(`[data-error-for="${field}"]`);
                if ($err) $err.textContent = Array.isArray(messages) ? messages[0] : messages;
            });
            $errorTxt.textContent = 'Corrige los errores marcados en rojo.';
            $errorBox.style.display = 'flex';
        }

        function collectErrors() {
            const errors = {};
            document.querySelectorAll('[data-error-for]').forEach((el) => {
                if (el.textContent.trim()) errors[el.dataset.errorFor] = el.textContent;
            });
            return errors;
        }

        function setLoading(loading) {
            $btnGuard.disabled = loading;
            $btnText.textContent = loading ?
                'Guardando...' :
                ($id.value ? 'Actualizar Clínica' : 'Registrar Clínica');
        }

        $modal?.addEventListener('click', (e) => {
            if (e.target.closest('[data-modal-close]')) closeModal();
            if (e.target === $modal) closeModal();
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && $modal.classList.contains('open')) closeModal();
        });
    })();
</script>
@endpush
