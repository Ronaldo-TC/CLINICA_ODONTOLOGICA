<div class="modal-backdrop" id="modalAsignacionRemision" aria-hidden="true">
    <div class="modal modal-lg modal-asignacion-remision" role="dialog" aria-modal="true" aria-labelledby="modalAsignacionRemisionTitulo">
        <div class="modal-header">
            <h3 id="modalAsignacionRemisionTitulo">Asignar estudiante</h3>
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
                <p style="color:var(--muted);">Cargando datos de la remisión...</p>
            </div>
        </div>
    </div>
</div>

@include('pacientes-remitidos.partials.modal-asignacion-script')
