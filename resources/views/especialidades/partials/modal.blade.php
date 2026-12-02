<div class="modal-backdrop" id="modalEspecialidad" aria-hidden="true">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalEspecialidadTitle">

        <div class="modal-header">
            <h3 id="modalEspecialidadTitle">Nueva asignación</h3>
            <button type="button" class="modal-close" onclick="cerrarModal()" aria-label="Cerrar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </div>

        <form id="formEspecialidad" method="POST" action="{{ route('especialidades.store') }}">
            @csrf
            <input type="hidden" name="_method" id="formEspecialidadMethod" value="POST">

            <div class="modal-body">

                {{-- ============================================================
                     USUARIO — Autocomplete por CI / nombre / usuario
                     ============================================================ --}}
                <div class="form-group form-group--relative specialty-autocomplete"
                    id="usuarioAutocompleteWrap">

                    <label for="e_usuario_buscar">
                        Usuario <span class="req">*</span>
                        <small class="form-hint form-hint--inline">
                            (busca por CI, nombre o usuario)
                        </small>
                    </label>

                    {{-- Input visible de búsqueda --}}
                    <input type="text"
                        id="e_usuario_buscar"
                        class="form-control"
                        placeholder="Escribe al menos 2 caracteres..."
                        autocomplete="off"
                        spellcheck="false">

                    {{-- Input oculto con el ID real del usuario seleccionado --}}
                    <input type="hidden" name="usuario_id" id="e_usuario_id">

                    {{-- Spinner de carga --}}
                    <div id="e_usuario_spinner" class="specialty-autocomplete__spinner is-hidden">
                    </div>

                    {{-- Botón limpiar --}}
                    <button type="button"
                        id="e_usuario_clear"
                        class="specialty-autocomplete__clear is-hidden"
                        aria-label="Limpiar usuario"
                    >
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <line x1="18" y1="6" x2="6" y2="18" />
                            <line x1="6" y1="6" x2="18" y2="18" />
                        </svg>
                    </button>

                    {{-- Dropdown de resultados --}}
                    <div id="e_usuario_dropdown" class="specialty-autocomplete__dropdown is-hidden">
                    </div>

                    {{-- Vista previa del usuario seleccionado --}}
                    <div id="e_usuario_seleccionado" class="specialty-autocomplete__selection is-hidden">
                    </div>

                    <span class="form-error" data-error="usuario_id"></span>
                </div>

                {{-- ============================================================
                     CLÍNICAS
                     ============================================================ --}}
                <div class="form-group specialty-clinics">
                    <label>
                        Clínicas <span class="req">*</span>
                        <small class="form-hint form-hint--inline">
                            (puedes seleccionar varias)
                        </small>
                    </label>

                    @php
                    // Agrupar clínicas por módulo
                    $porModulo = $clinicas->groupBy('modulo');
                    @endphp

                    @foreach ($porModulo as $modulo => $items)
                    <div class="specialty-clinics__group">
                        <div class="specialty-clinics__title">
                            {{ $modulo ?: 'Sin módulo' }}
                        </div>

                        <div class="checkbox-grid">
                            @foreach ($items as $c)
                            <label class="checkbox-item">
                                <input type="checkbox"
                                    name="clinica_ids[]"
                                    value="{{ $c->id }}">
                                <span>
                                    {{ $c->especialidad }}
                                    @if ($c->curso > 0)
                                    <small class="text-muted">({{ $c->curso }}°)</small>
                                    @endif
                                </span>
                            </label>
                            @endforeach
                        </div>
                    </div>
                    @endforeach

                    <span class="form-error" data-error="clinica_ids"></span>
                </div>

                {{-- ============================================================
                     ROTACIÓN Y FECHA
                     ============================================================ --}}
                <div class="form-grid">
                    <div class="form-group">
                        <label for="e_rotacion">Rotación <span class="req">*</span></label>
                        <input type="number"
                            name="rotacion"
                            id="e_rotacion"
                            class="form-control"
                            value="0"
                            min="-1"
                            max="100"
                            required>
                        <small class="field-note">
                            -1 = sin rotación, 0+ = número de rotación
                        </small>
                        <span class="form-error" data-error="rotacion"></span>
                    </div>

                    <div class="form-group">
                        <label for="e_fecha_inicio">Fecha inicio</label>
                        <input type="date"
                            name="fecha_inicio"
                            id="e_fecha_inicio"
                            class="form-control">
                        <span class="form-error" data-error="fecha_inicio"></span>
                    </div>
                </div>

                {{-- ============================================================
                     RESPONSABLE DE ADMISIÓN
                     ============================================================ --}}
                <div class="switch-item mt-16">
                    <input type="checkbox" name="responsable_admision" id="e_responsable" value="1">
                    <span class="switch-track"><span class="switch-thumb"></span></span>
                    <span class="switch-label">Es responsable de admisión</span>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal()">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btnGuardarEspecialidad">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12" />
                    </svg>
                    <span id="btnGuardarEspecialidadText">Asignar</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ============================================================
     JS del autocomplete — autocontenido, sin depender del index
     ============================================================ --}}
<script>
    (function() {
        // Evitar doble inicialización si el modal se renderiza varias veces
        if (window.__usuarioAutocompleteInit) return;
        window.__usuarioAutocompleteInit = true;

        const URL_BUSCAR_USUARIOS = "{{ route('especialidades.buscar-usuarios') }}";

        // Referencias DOM (se resuelven al momento de usarse porque el modal
        // se incluye en cada render y las referencias podrían ser nulas antes)
        const getEl = (id) => document.getElementById(id);

        let timer = null;
        let activeIdx = -1;
        let results = [];

        // ─── Escapar HTML ─────────────────────────────────────────
        function escapeHtml(s) {
            return String(s ?? '').replace(/[&<>"']/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            })[c]);
        }

        // ─── Reset visual completo ────────────────────────────────
        function resetAutocomplete() {
            const input = getEl('e_usuario_buscar');
            const inputId = getEl('e_usuario_id');
            const dropdown = getEl('e_usuario_dropdown');
            const preview = getEl('e_usuario_seleccionado');
            const clearBtn = getEl('e_usuario_clear');
            const spinner = getEl('e_usuario_spinner');

            if (input) input.value = '';
            if (inputId) inputId.value = '';
            if (dropdown) {
                dropdown.style.display = 'none';
                dropdown.innerHTML = '';
            }
            if (preview) preview.style.display = 'none';
            if (clearBtn) clearBtn.style.display = 'none';
            if (spinner) spinner.style.display = 'none';

            results = [];
            activeIdx = -1;
        }
        window.resetUsuarioAutocomplete = resetAutocomplete;

        // ─── Render de resultados ─────────────────────────────────
        function renderResults() {
            const dropdown = getEl('e_usuario_dropdown');
            if (!dropdown) return;

            if (results.length === 0) {
                dropdown.innerHTML = `
                <div class="autocomplete-message autocomplete-message--empty">
                    Sin resultados para esa búsqueda.
                </div>`;
                return;
            }

            dropdown.innerHTML = results.map((u, i) => `
            <div class="autocomplete-item specialty-user-result"
                 data-index="${i}"
                 data-id="${escapeHtml(u.id)}"
                 data-nombre="${escapeHtml(u.nombre_completo)}"
                 data-ci="${escapeHtml(u.ci || '')}"
                 data-roles="${escapeHtml(u.roles || '')}">
                <div class="specialty-user-result__avatar">
                    ${escapeHtml(u.initials || '?')}
                </div>
                <div class="specialty-user-result__content">
                    <span class="specialty-user-result__name">
                        ${escapeHtml(u.nombre_completo)}
                    </span>
                    <span class="specialty-user-result__meta">
                        CI: ${escapeHtml(u.ci || '—')} · ${escapeHtml(u.roles || '')}
                    </span>
                </div>
            </div>
        `).join('');

            dropdown.querySelectorAll('.autocomplete-item').forEach(el => {
                el.addEventListener('mouseenter', () => {
                    activeIdx = parseInt(el.dataset.index, 10);
                    updateActive();
                });
                el.addEventListener('click', () => seleccionar(el));
            });
        }

        function updateActive() {
            const dropdown = getEl('e_usuario_dropdown');
            if (!dropdown) return;

            dropdown.querySelectorAll('.autocomplete-item').forEach((el, i) => {
                if (i === activeIdx) {
                    el.style.background = 'var(--surface-soft)';
                    el.scrollIntoView({
                        block: 'nearest'
                    });
                } else {
                    el.style.background = '';
                }
            });
        }

        // ─── Búsqueda ─────────────────────────────────────────────
        async function buscar(q) {
            const dropdown = getEl('e_usuario_dropdown');
            const spinner = getEl('e_usuario_spinner');
            if (!dropdown) return;

            spinner && (spinner.style.display = 'block');
            dropdown.style.display = 'block';
            dropdown.innerHTML = '<div class="autocomplete-message">Buscando...</div>';

            try {
                const res = await fetch(
                    `${URL_BUSCAR_USUARIOS}?q=${encodeURIComponent(q)}`, {
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                    }
                );

                if (!res.ok) throw new Error('Error al buscar usuarios');

                const data = await res.json();
                results = data.results || [];
                activeIdx = -1;
                renderResults();

            } catch (err) {
                dropdown.innerHTML = `
                <div class="autocomplete-message autocomplete-message--error">
                    ${escapeHtml(err.message)}
                </div>`;
            } finally {
                spinner && (spinner.style.display = 'none');
            }
        }

        // ─── Selección ────────────────────────────────────────────
        function seleccionar(el) {
            const input = getEl('e_usuario_buscar');
            const inputId = getEl('e_usuario_id');
            const dropdown = getEl('e_usuario_dropdown');
            const preview = getEl('e_usuario_seleccionado');
            const clearBtn = getEl('e_usuario_clear');

            const id = el.dataset.id;
            const nombre = el.dataset.nombre;
            const ci = el.dataset.ci;
            const roles = el.dataset.roles;

            if (input) input.value = nombre;
            if (inputId) inputId.value = id;

            if (preview) {
                preview.innerHTML = `
                <div class="specialty-user-selection">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none"
                         stroke="#16a34a" stroke-width="2.2"
                         stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12" />
                    </svg>
                    <span>
                        <strong>${escapeHtml(nombre)}</strong>
                        · CI ${escapeHtml(ci || '—')}
                        · <em>${escapeHtml(roles || '')}</em>
                    </span>
                </div>`;
                preview.style.display = 'block';
            }

            if (dropdown) {
                dropdown.style.display = 'none';
                dropdown.innerHTML = '';
            }
            if (clearBtn) clearBtn.style.display = 'block';

            // Limpiar error de validación
            const err = document.querySelector('[data-error="usuario_id"]');
            if (err) err.textContent = '';
        }

        // ─── Listeners (delegados, para funcionar aunque el modal se re-renderice) ──
        document.addEventListener('input', function(e) {
            if (e.target.id !== 'e_usuario_buscar') return;

            const q = e.target.value.trim();
            const inputId = getEl('e_usuario_id');
            const preview = getEl('e_usuario_seleccionado');
            const clearBtn = getEl('e_usuario_clear');
            const dropdown = getEl('e_usuario_dropdown');

            // Si el usuario edita después de haber seleccionado, invalidar
            if (inputId) inputId.value = '';
            if (preview) preview.style.display = 'none';

            if (q.length < 2) {
                if (dropdown) {
                    dropdown.style.display = 'none';
                    dropdown.innerHTML = '';
                }
                if (clearBtn) clearBtn.style.display = 'none';
                return;
            }

            if (clearBtn) clearBtn.style.display = 'block';

            clearTimeout(timer);
            timer = setTimeout(() => buscar(q), 250);
        });

        document.addEventListener('keydown', function(e) {
            if (e.target.id !== 'e_usuario_buscar') return;

            const dropdown = getEl('e_usuario_dropdown');
            if (!dropdown || dropdown.style.display === 'none' || results.length === 0) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                activeIdx = Math.min(activeIdx + 1, results.length - 1);
                updateActive();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeIdx = Math.max(activeIdx - 1, 0);
                updateActive();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (activeIdx >= 0) {
                    const el = dropdown.querySelector(`.autocomplete-item[data-index="${activeIdx}"]`);
                    if (el) seleccionar(el);
                }
            } else if (e.key === 'Escape') {
                dropdown.style.display = 'none';
            }
        });

        document.addEventListener('click', function(e) {
            // Cerrar dropdown al hacer clic fuera
            const wrap = getEl('usuarioAutocompleteWrap');
            if (wrap && !wrap.contains(e.target)) {
                const dropdown = getEl('e_usuario_dropdown');
                if (dropdown) dropdown.style.display = 'none';
            }

            // Botón limpiar
            if (e.target.closest('#e_usuario_clear')) {
                resetAutocomplete();
                getEl('e_usuario_buscar')?.focus();
            }
        });

        // ─── Validación al enviar el form ─────────────────────────
        document.addEventListener('submit', function(e) {
            if (e.target.id !== 'formEspecialidad') return;

            const inputId = getEl('e_usuario_id');
            if (!inputId || !inputId.value) {
                e.preventDefault();
                e.stopImmediatePropagation();
                window.mostrarToast?.('warning', 'Selecciona un usuario de la lista.');
                getEl('e_usuario_buscar')?.focus();
            }
        }, true); // ← captura: se ejecuta antes del listener del index
    })();
</script>
