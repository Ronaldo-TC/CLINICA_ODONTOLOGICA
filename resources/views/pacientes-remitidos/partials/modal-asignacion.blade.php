@pushOnce('styles', 'modal-asignacion-remision-styles')
<style>
    .modal-asignacion-remision {
        max-width: 780px !important;
    }

    .modal-asignacion-remision > .modal-header {
        align-items: flex-start;
        padding: 20px 24px;
        background:
            radial-gradient(circle at 90% -30%, rgba(7, 143, 160, 0.18), transparent 48%),
            linear-gradient(135deg, var(--surface), var(--surface-soft));
    }

    .modal-asignacion-titulo {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .modal-asignacion-titulo-icono,
    .modal-asignacion-resumen-icono {
        display: grid;
        place-items: center;
        flex: 0 0 auto;
        color: var(--teal-dark);
        background: rgba(7, 143, 160, 0.12);
    }

    .modal-asignacion-titulo-icono {
        width: 42px;
        height: 42px;
        border: 1px solid rgba(7, 143, 160, 0.18);
        border-radius: 13px;
    }

    .modal-asignacion-titulo-icono svg,
    .modal-asignacion-resumen-icono svg,
    .modal-asignacion-ayuda svg {
        width: 20px;
        height: 20px;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .modal-asignacion-titulo-texto {
        min-width: 0;
    }

    .modal-asignacion-remision .modal-header h3 {
        margin: 0;
        font-size: 17px;
    }

    .modal-asignacion-subtitulo {
        display: block;
        margin-top: 3px;
        color: var(--muted);
        font: 400 12.5px/1.45 -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    }

    #modalAsignacionRemisionContenido,
    .modal-asignacion-form {
        display: flex;
        flex: 1;
        flex-direction: column;
        min-height: 0;
        overflow: hidden;
    }

    .modal-asignacion-form .modal-body {
        display: flex;
        flex-direction: column;
        gap: 18px;
        padding: 22px 24px 24px;
    }

    .modal-asignacion-resumen {
        display: grid;
        grid-template-columns: minmax(0, 1.4fr) minmax(210px, 0.8fr);
        gap: 10px;
        padding: 10px;
        border: 1px solid var(--line);
        border-radius: 15px;
        background: var(--surface-soft);
    }

    .modal-asignacion-resumen-item {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 0;
        padding: 11px 12px;
        border: 1px solid transparent;
        border-radius: 11px;
        background: var(--surface);
    }

    .modal-asignacion-resumen-icono {
        width: 36px;
        height: 36px;
        border-radius: 10px;
    }

    .modal-asignacion-resumen-dato {
        display: flex;
        flex: 1;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
    }

    .modal-asignacion-resumen-dato > span:first-child {
        color: var(--muted);
        font: 600 10.5px/1.3 -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        letter-spacing: 0.05em;
        text-transform: uppercase;
    }

    .modal-asignacion-resumen-dato strong {
        overflow: hidden;
        color: var(--ink);
        font: 650 13.5px/1.4 -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .modal-asignacion-resumen-dato small {
        font-size: 11.5px;
    }

    .modal-asignacion-resumen .badge {
        align-self: flex-start;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .modal-asignacion-ayuda {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin: 0;
        padding: 11px 13px;
        border-radius: 11px;
        font-size: 12.5px;
        line-height: 1.45;
    }

    .modal-asignacion-ayuda svg {
        width: 17px;
        height: 17px;
        margin-top: 1px;
        flex: 0 0 auto;
    }

    .modal-asignacion-pasos {
        display: grid;
        grid-template-columns: minmax(0, 1.35fr) minmax(230px, 0.8fr);
        gap: 14px;
        align-items: start;
    }

    .modal-asignacion-paso {
        min-width: 0;
        padding: 16px;
        border: 1px solid var(--line);
        border-radius: 14px;
        background: var(--surface);
        box-shadow: 0 4px 14px rgba(24, 37, 45, 0.04);
    }

    .modal-asignacion-paso-cabecera {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin-bottom: 14px;
    }

    .modal-asignacion-paso-numero {
        display: grid;
        width: 25px;
        height: 25px;
        place-items: center;
        flex: 0 0 auto;
        border-radius: 8px;
        color: #fff;
        background: linear-gradient(135deg, var(--cyan), var(--teal));
        font: 700 11px/1 -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        box-shadow: 0 4px 10px rgba(7, 143, 160, 0.2);
    }

    .modal-asignacion-paso-cabecera h4 {
        margin: 0;
        color: var(--ink);
        font: 650 13.5px/1.35 -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    }

    .modal-asignacion-paso-cabecera p {
        margin: 2px 0 0;
        color: var(--muted);
        font: 400 11.5px/1.4 -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    }

    .modal-asignacion-busqueda label,
    .modal-asignacion-responsable label {
        margin-bottom: 2px;
    }

    .modal-asignacion-busqueda .autocomplete-input {
        padding-left: 40px;
        background-image: none;
    }

    .modal-asignacion-busqueda-icono {
        position: absolute;
        top: 50%;
        left: 13px;
        z-index: 1;
        width: 17px;
        height: 17px;
        fill: none;
        stroke: var(--muted);
        stroke-width: 2;
        stroke-linecap: round;
        transform: translateY(-50%);
        pointer-events: none;
    }

    .modal-asignacion-busqueda-meta {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        margin-top: 2px;
    }

    .modal-asignacion-busqueda-meta [data-estudiante-contador] {
        flex: 0 0 auto;
        color: var(--teal-dark);
        font-weight: 600;
    }

    .modal-asignacion-seleccion {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 11px 12px;
        border: 1px solid var(--success-border);
        border-radius: 11px;
        background: var(--success-bg);
    }

    .modal-asignacion-seleccion[hidden] {
        display: none;
    }

    .modal-asignacion-seleccion-label {
        margin-bottom: 1px;
        color: #166534;
        font: 700 10px/1.3 -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .modal-asignacion-seleccion .btn {
        flex: 0 0 auto;
    }

    .modal-asignacion-responsable-dato {
        display: flex;
        gap: 10px;
        align-items: center;
        min-height: 46px;
        padding: 10px 12px;
        border: 1px solid var(--line);
        border-radius: 10px;
        background: var(--surface-soft);
    }

    .modal-asignacion-responsable-avatar {
        display: grid;
        width: 30px;
        height: 30px;
        place-items: center;
        flex: 0 0 auto;
        border-radius: 50%;
        color: #fff;
        background: linear-gradient(135deg, var(--teal), var(--cyan));
        font: 700 11px/1 -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    }

    .modal-asignacion-responsable-dato div {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .modal-asignacion-responsable-dato strong {
        overflow: hidden;
        color: var(--ink);
        font-size: 13px;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .modal-asignacion-form .modal-footer {
        justify-content: space-between;
    }

    .modal-asignacion-form .modal-footer .btn-primary {
        min-width: 260px;
    }

    :root[data-theme="dark"] .modal-asignacion-titulo-icono,
    :root[data-theme="dark"] .modal-asignacion-resumen-icono {
        color: #67e8f9;
        background: rgba(8, 145, 178, 0.18);
    }

    :root[data-theme="dark"] .modal-asignacion-seleccion-label {
        color: #86efac;
    }

    @media (max-width: 720px) {
        .modal-asignacion-resumen,
        .modal-asignacion-pasos {
            grid-template-columns: 1fr;
        }

        .modal-asignacion-form .modal-footer .btn-primary {
            min-width: 0;
        }
    }

    @media (max-width: 640px) {
        .modal-asignacion-remision > .modal-header {
            padding: 14px 16px;
        }

        .modal-asignacion-titulo-icono {
            width: 38px;
            height: 38px;
        }

        .modal-asignacion-subtitulo {
            display: none;
        }

        .modal-asignacion-form .modal-body {
            gap: 14px;
            padding: 16px;
        }

        .modal-asignacion-resumen {
            padding: 8px;
        }

        .modal-asignacion-paso {
            padding: 14px;
        }

        .modal-asignacion-busqueda-meta {
            flex-direction: column;
            gap: 3px;
        }

        .modal-asignacion-seleccion {
            align-items: flex-start;
            flex-wrap: wrap;
        }

        .modal-asignacion-seleccion .btn {
            width: 100%;
            margin-top: 2px;
        }
    }
</style>
@endPushOnce

<div class="modal-backdrop" id="modalAsignacionRemision" aria-hidden="true">
    <div class="modal modal-lg modal-asignacion-remision" role="dialog" aria-modal="true" aria-labelledby="modalAsignacionRemisionTitulo">
        <div class="modal-header">
            <div class="modal-asignacion-titulo">
                <span class="modal-asignacion-titulo-icono" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                        <path d="M19 8v6M22 11h-6" />
                    </svg>
                </span>
                <span class="modal-asignacion-titulo-texto">
                    <h3 id="modalAsignacionRemisionTitulo">Asignar estudiante</h3>
                    <span class="modal-asignacion-subtitulo">Seleccione quién continuará la atención del paciente.</span>
                </span>
            </div>
            <button type="button" class="modal-close" data-asignacion-close aria-label="Cerrar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </div>

        <div id="modalAsignacionRemisionContenido">
            <div class="modal-body">
                <p class="text-muted">Cargando datos de la remisión...</p>
            </div>
        </div>
    </div>
</div>

@include('pacientes-remitidos.partials.modal-asignacion-script')
