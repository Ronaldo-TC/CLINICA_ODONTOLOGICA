{{-- Modal de alta y edición del catálogo de insumos. --}}
@pushOnce('styles', 'insumo-modal-styles')
<style>
    #modalInsumo .insumo-modal {
        width: min(940px, calc(100vw - 32px));
        max-width: 940px;
        border: 1px solid color-mix(in srgb, var(--teal) 12%, var(--line));
        border-radius: 20px;
        box-shadow: 0 32px 90px rgba(4, 27, 29, 0.3);
    }

    #modalInsumo .insumo-modal__header {
        align-items: flex-start;
        padding: 22px 24px;
        background:
            radial-gradient(circle at 8% 10%, color-mix(in srgb, var(--cyan) 13%, transparent), transparent 34%),
            linear-gradient(180deg, var(--surface), color-mix(in srgb, var(--surface-soft) 58%, var(--surface)));
    }

    #modalInsumo .insumo-modal__heading {
        display: flex;
        min-width: 0;
        align-items: center;
        gap: 14px;
    }

    #modalInsumo .insumo-modal__heading-icon {
        display: grid;
        width: 44px;
        height: 44px;
        flex: 0 0 44px;
        place-items: center;
        border: 1px solid color-mix(in srgb, var(--teal) 18%, var(--line));
        border-radius: 13px;
        color: var(--teal-dark);
        background: color-mix(in srgb, var(--teal) 10%, var(--surface));
        box-shadow: 0 8px 20px color-mix(in srgb, var(--teal) 12%, transparent);
    }

    #modalInsumo .insumo-modal__heading-icon svg {
        width: 22px;
        height: 22px;
    }

    #modalInsumo .insumo-modal__heading-copy {
        min-width: 0;
    }

    #modalInsumo .insumo-modal__eyebrow {
        display: block;
        margin-bottom: 3px;
        color: var(--teal);
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 0.13em;
        line-height: 1.2;
        text-transform: uppercase;
    }

    #modalInsumo .insumo-modal__header h3 {
        margin: 0;
        font-size: 19px;
        font-weight: 750;
        letter-spacing: -0.025em;
    }

    #modalInsumo .insumo-modal__description {
        margin: 4px 0 0;
        color: var(--muted);
        font-size: 12.5px;
        line-height: 1.45;
    }

    #modalInsumo .insumo-modal__body {
        padding: 22px 24px 24px;
        background: color-mix(in srgb, var(--surface-soft) 24%, var(--surface));
    }

    #modalInsumo .insumo-modal__layout {
        display: grid;
        gap: 16px;
    }

    #modalInsumo .insumo-modal__section {
        overflow: hidden;
        border: 1px solid color-mix(in srgb, var(--line) 92%, transparent);
        border-radius: 14px;
        background: var(--surface);
        box-shadow: 0 7px 22px rgba(24, 37, 45, 0.045);
    }

    #modalInsumo .insumo-modal__section-header {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 14px 16px;
        border-bottom: 1px solid color-mix(in srgb, var(--line) 78%, transparent);
        background: linear-gradient(90deg, color-mix(in srgb, var(--teal) 5%, var(--surface)), var(--surface));
    }

    #modalInsumo .insumo-modal__section-icon {
        display: grid;
        width: 32px;
        height: 32px;
        flex: 0 0 32px;
        place-items: center;
        border-radius: 9px;
        color: var(--teal);
        background: color-mix(in srgb, var(--teal) 9%, var(--surface-soft));
    }

    #modalInsumo .insumo-modal__section-icon svg {
        width: 17px;
        height: 17px;
    }

    #modalInsumo .insumo-modal__section-copy {
        min-width: 0;
    }

    #modalInsumo .insumo-modal__section-title {
        display: block;
        color: var(--ink);
        font-size: 13px;
        font-weight: 750;
        line-height: 1.3;
    }

    #modalInsumo .insumo-modal__section-description {
        display: block;
        margin-top: 2px;
        color: var(--muted);
        font-size: 11.5px;
        line-height: 1.35;
    }

    #modalInsumo .insumo-modal__section-content {
        padding: 16px;
    }

    #modalInsumo .insumo-modal__grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 15px;
    }

    #modalInsumo .insumo-modal__stock-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    #modalInsumo .form-group {
        min-width: 0;
        margin: 0;
    }

    #modalInsumo .form-group > label,
    #modalInsumo .insumo-treatment-heading > label {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-bottom: 7px;
        color: var(--ink);
        font-size: 12px;
        font-weight: 700;
    }

    #modalInsumo .form-control {
        min-height: 44px;
        border-radius: 10px;
        background: var(--control-bg);
        transition: border-color var(--transition-fast), box-shadow var(--transition-fast);
    }

    #modalInsumo .form-control:hover:not(:disabled) {
        border-color: color-mix(in srgb, var(--teal) 34%, var(--line));
    }

    #modalInsumo .form-control:focus {
        border-color: var(--teal);
        box-shadow: var(--focus-ring);
    }

    #modalInsumo .insumo-treatment-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 8px;
    }

    #modalInsumo .insumo-treatment-heading > label {
        margin-bottom: 0;
    }

    #modalInsumo #insumo-tratamientos-actuales {
        flex-shrink: 0;
        padding: 4px 8px;
        border: 1px solid color-mix(in srgb, var(--teal) 17%, var(--line));
        border-radius: 999px;
        color: var(--teal-dark);
        background: color-mix(in srgb, var(--teal) 8%, var(--surface));
        font-size: 10.5px;
        font-weight: 750;
    }

    #modalInsumo .insumo-treatment-list {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(min(100%, 210px), 1fr));
        gap: 8px;
        min-height: 76px;
        max-height: 228px;
        overflow-y: auto;
        padding: 10px;
        border: 1px solid var(--line);
        border-radius: 11px;
        background: color-mix(in srgb, var(--surface-soft) 62%, var(--surface));
        scrollbar-color: color-mix(in srgb, var(--teal) 30%, var(--line)) transparent;
    }

    #modalInsumo .insumo-treatment-list.is-disabled {
        opacity: 0.72;
        cursor: not-allowed;
    }

    #modalInsumo .insumo-treatment-list.is-invalid {
        border-color: var(--danger);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--danger) 12%, transparent);
    }

    #modalInsumo .insumo-treatment-option {
        display: flex;
        min-width: 0;
        align-items: flex-start;
        gap: 9px;
        padding: 10px 11px;
        border: 1px solid color-mix(in srgb, var(--line) 88%, transparent);
        border-radius: 9px;
        color: var(--ink);
        background: var(--surface);
        cursor: pointer;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.35;
        transition: border-color var(--transition-fast), background var(--transition-fast), transform var(--transition-fast);
    }

    #modalInsumo .insumo-treatment-option:hover {
        border-color: color-mix(in srgb, var(--teal) 35%, var(--line));
        background: color-mix(in srgb, var(--teal) 5%, var(--surface));
        transform: translateY(-1px);
    }

    #modalInsumo .insumo-treatment-option:has(input:checked) {
        border-color: color-mix(in srgb, var(--teal) 58%, var(--line));
        color: var(--teal-dark);
        background: color-mix(in srgb, var(--teal) 9%, var(--surface));
    }

    #modalInsumo .insumo-treatment-option input {
        width: 16px;
        height: 16px;
        flex: 0 0 16px;
        margin-top: 1px;
        accent-color: var(--teal);
    }

    #modalInsumo .insumo-treatment-empty {
        grid-column: 1 / -1;
        align-self: center;
        margin: 0;
        padding: 12px;
        color: var(--muted);
        font-size: 12px;
        text-align: center;
    }

    #modalInsumo .insumo-modal__hint {
        display: flex;
        align-items: flex-start;
        gap: 6px;
        margin-top: 8px;
        color: var(--muted);
        font-size: 11px;
        line-height: 1.45;
    }

    #modalInsumo .insumo-modal__hint svg {
        width: 14px;
        height: 14px;
        flex: 0 0 14px;
        margin-top: 1px;
    }

    #modalInsumo .form-error {
        min-height: 16px;
        margin-top: 4px;
        font-size: 11px;
    }

    #modalInsumo .insumo-modal__alert {
        margin: 0;
    }

    #modalInsumo .insumo-modal__footer {
        justify-content: space-between;
        gap: 14px;
        padding: 15px 24px;
    }

    #modalInsumo .insumo-modal__required-note {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: var(--muted);
        font-size: 11.5px;
    }

    #modalInsumo .insumo-modal__actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    #modalInsumo .insumo-modal__actions .btn {
        min-height: 40px;
    }

    #modalInsumo .insumo-modal__save {
        display: inline-flex;
        min-width: 150px;
        align-items: center;
        justify-content: center;
        gap: 7px;
    }

    #modalInsumo .insumo-modal__save svg {
        width: 16px;
        height: 16px;
    }

    @media (max-width: 720px) {
        #modalInsumo .insumo-modal {
            width: min(100% - 20px, 940px);
            max-height: calc(100dvh - 20px);
            border-radius: 16px;
        }

        #modalInsumo .insumo-modal__header,
        #modalInsumo .insumo-modal__body,
        #modalInsumo .insumo-modal__footer {
            padding-right: 16px;
            padding-left: 16px;
        }

        #modalInsumo .insumo-modal__grid,
        #modalInsumo .insumo-modal__stock-grid {
            grid-template-columns: 1fr;
        }

        #modalInsumo .insumo-modal__section-description {
            display: none;
        }

        #modalInsumo .insumo-modal__footer {
            align-items: stretch;
            flex-direction: column;
        }

        #modalInsumo .insumo-modal__required-note {
            justify-content: center;
        }

        #modalInsumo .insumo-modal__actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        #modalInsumo .insumo-modal__actions .btn {
            width: 100%;
        }
    }

    @media (max-width: 430px) {
        #modalInsumo .insumo-modal__heading-icon {
            display: none;
        }

        #modalInsumo .insumo-modal__description {
            display: none;
        }

        #modalInsumo .insumo-treatment-heading {
            align-items: flex-start;
            flex-direction: column;
        }

        #modalInsumo .insumo-modal__actions {
            grid-template-columns: 1fr;
        }
    }
</style>
@endPushOnce

<div class="modal-backdrop" id="modalInsumo">
    <div class="modal modal-lg insumo-modal" role="dialog" aria-modal="true"
        aria-labelledby="modalInsumoTitulo" aria-describedby="modalInsumoDescripcion">
        <form id="formInsumo" novalidate
            data-store="{{ route('insumos.store') }}"
            data-update="{{ route('insumos.update', '__INSUMO__') }}"
            data-tratamientos="{{ route('insumos.tratamientos-por-clinica', '__CLINICA__') }}"
            data-restauracion-verificar="{{ route('insumos.verificar-restauracion') }}"
            data-restauracion-ejecutar="{{ route('insumos.restaurar') }}"
            data-restauracion-campos="clinica_id,nombre"
            data-restauracion-error="nombre"
            data-restauracion-id="insumo_id"
            data-restauracion-evento="insumo:guardado">
            @csrf
            <input type="hidden" name="_method" id="formMethod" value="POST">
            <input type="hidden" name="insumo_id" id="formInsumoId" value="">

            <div class="modal-header insumo-modal__header">
                <div class="insumo-modal__heading">
                    <span class="insumo-modal__heading-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 8 12 3 3 8l9 5 9-5Z" />
                            <path d="m3 12 9 5 9-5" />
                            <path d="m3 16 9 5 9-5" />
                        </svg>
                    </span>
                    <div class="insumo-modal__heading-copy">
                        <span class="insumo-modal__eyebrow">Inventario clínico</span>
                        <h3 id="modalInsumoTitulo">Nuevo Insumo</h3>
                        <p class="insumo-modal__description" id="modalInsumoDescripcion">
                            Registra el material, asígnalo a sus tratamientos y define sus niveles de existencia.
                        </p>
                    </div>
                </div>
                <button type="button" class="modal-close" data-modal-close aria-label="Cerrar modal">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </button>
            </div>

            <div class="modal-body insumo-modal__body">
                <div class="insumo-modal__layout">
                    <section class="insumo-modal__section" aria-labelledby="insumo-identificacion-titulo">
                        <header class="insumo-modal__section-header">
                            <span class="insumo-modal__section-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="9" />
                                    <path d="M8 12h8M12 8v8" />
                                </svg>
                            </span>
                            <div class="insumo-modal__section-copy">
                                <strong class="insumo-modal__section-title" id="insumo-identificacion-titulo">
                                    Identificación
                                </strong>
                                <span class="insumo-modal__section-description">
                                    Define dónde se utiliza y cómo se reconocerá en el catálogo.
                                </span>
                            </div>
                        </header>
                        <div class="insumo-modal__section-content">
                            <div class="insumo-modal__grid">
                                <div class="form-group">
                                    <label for="clinica_id">
                                        Clínica <span class="req" aria-hidden="true">*</span>
                                    </label>
                                    <select id="clinica_id" name="clinica_id" class="form-control"
                                        required aria-describedby="error-clinica-id">
                                        <option value="">Seleccione una clínica...</option>
                                        @foreach ($clinicas as $clinica)
                                            <option value="{{ $clinica->id }}">{{ $clinica->especialidad }}</option>
                                        @endforeach
                                    </select>
                                    <span class="form-error" id="error-clinica-id" data-error-for="clinica_id"></span>
                                </div>

                                <div class="form-group">
                                    <label for="nombre">
                                        Nombre del insumo <span class="req" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text" id="nombre" name="nombre" class="form-control"
                                        required maxlength="100" autocomplete="off"
                                        placeholder="Ej.: Resina compuesta A2"
                                        aria-describedby="error-nombre">
                                    <span class="form-error" id="error-nombre" data-error-for="nombre"></span>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="insumo-modal__section" aria-labelledby="insumo-tratamientos-label">
                        <header class="insumo-modal__section-header">
                            <span class="insumo-modal__section-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M8 3v3M16 3v3M4 9h16" />
                                    <rect x="4" y="5" width="16" height="16" rx="2" />
                                    <path d="m9 15 2 2 4-5" />
                                </svg>
                            </span>
                            <div class="insumo-modal__section-copy">
                                <strong class="insumo-modal__section-title">Uso clínico</strong>
                                <span class="insumo-modal__section-description">
                                    El insumo estará disponible únicamente en los tratamientos seleccionados.
                                </span>
                            </div>
                        </header>
                        <div class="insumo-modal__section-content">
                            <div class="insumo-treatment-heading">
                                <label id="insumo-tratamientos-label">
                                    Tratamientos que utilizan este insumo <span class="req" aria-hidden="true">*</span>
                                </label>
                                <small id="insumo-tratamientos-actuales" aria-live="polite">0 seleccionados</small>
                            </div>
                            <div id="insumo-tratamiento-list" class="insumo-treatment-list is-disabled"
                                role="group" aria-labelledby="insumo-tratamientos-label"
                                aria-describedby="insumo-tratamientos-ayuda error-tratamiento-ids"
                                aria-disabled="true">
                                <p class="insumo-treatment-empty">Primero seleccione una clínica.</p>
                            </div>
                            <span class="form-error" id="error-tratamiento-ids" data-error-for="tratamiento_ids"></span>
                            <small class="insumo-modal__hint" id="insumo-tratamientos-ayuda">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9" />
                                    <path d="M12 11v5M12 8h.01" />
                                </svg>
                                La cantidad y el stock mínimo se registran una sola vez y se comparten entre todos los tratamientos elegidos.
                            </small>
                        </div>
                    </section>

                    <section class="insumo-modal__section" aria-labelledby="insumo-existencias-titulo">
                        <header class="insumo-modal__section-header">
                            <span class="insumo-modal__section-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 7h16v13H4zM7 4h10v3M8 11h8" />
                                </svg>
                            </span>
                            <div class="insumo-modal__section-copy">
                                <strong class="insumo-modal__section-title" id="insumo-existencias-titulo">
                                    Control de existencias
                                </strong>
                                <span class="insumo-modal__section-description">
                                    Configura el stock disponible, su unidad y el umbral de reposición.
                                </span>
                            </div>
                        </header>
                        <div class="insumo-modal__section-content">
                            <div class="insumo-modal__grid insumo-modal__stock-grid">
                                <div class="form-group">
                                    <label for="cantidad_numerica">
                                        Stock actual <span class="req" aria-hidden="true">*</span>
                                    </label>
                                    <input type="number" id="cantidad_numerica" name="cantidad_numerica"
                                        class="form-control" required min="0" step="0.01" inputmode="decimal"
                                        placeholder="0.00" aria-describedby="error-cantidad-numerica">
                                    <span class="form-error" id="error-cantidad-numerica"
                                        data-error-for="cantidad_numerica"></span>
                                </div>

                                <div class="form-group">
                                    <label for="cantidad">Medida Volumétrica / Unidad</label>
                                    <input type="text" id="cantidad" name="cantidad" class="form-control"
                                        maxlength="100" autocomplete="off"
                                        placeholder="Ej.: ml, gramos, pares"
                                        aria-describedby="error-cantidad">
                                    <span class="form-error" id="error-cantidad" data-error-for="cantidad"></span>
                                </div>

                                <div class="form-group">
                                    <label for="stock_minimo">
                                        Stock mínimo <span class="req" aria-hidden="true">*</span>
                                    </label>
                                    <input type="number" id="stock_minimo" name="stock_minimo"
                                        class="form-control" required min="0" step="0.01" inputmode="decimal"
                                        placeholder="0.00" aria-describedby="stock-minimo-ayuda error-stock-minimo">
                                    <small class="insumo-modal__hint" id="stock-minimo-ayuda">
                                        Se avisará al alcanzar este nivel.
                                    </small>
                                    <span class="form-error" id="error-stock-minimo" data-error-for="stock_minimo"></span>
                                </div>
                            </div>
                        </div>
                    </section>

                    <div id="formInsumoError"
                        class="alert alert-danger is-hidden form-alert-spaced insumo-modal__alert"
                        role="alert" aria-live="assertive">
                        <span class="alert-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10" />
                                <line x1="12" y1="8" x2="12" y2="12" />
                                <line x1="12" y1="16" x2="12.01" y2="16" />
                            </svg>
                        </span>
                        <span id="formInsumoErrorText">Corrige los errores del formulario.</span>
                    </div>
                </div>
            </div>

            <div class="modal-footer insumo-modal__footer">
                <span class="insumo-modal__required-note">
                    <span class="req" aria-hidden="true">*</span> Campos obligatorios
                </span>
                <div class="insumo-modal__actions">
                    <button type="button" class="btn btn-secondary" data-modal-close>Cancelar</button>
                    <button type="submit" class="btn btn-primary insumo-modal__save" id="btnGuardarInsumo">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12 10 17 19 7" />
                        </svg>
                        <span id="btnGuardarInsumoText">Guardar Insumo</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@pushOnce('scripts', 'insumo-registro')
<script src="{{ asset('js/insumo-registro.js') }}" defer></script>
@endPushOnce
