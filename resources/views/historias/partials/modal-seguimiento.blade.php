<div class="modal-backdrop" id="modalSeguimientoHistoria" data-seguimiento-base="{{ url('/historias') }}">
    <div class="modal modal-lg seguimiento-modal" role="dialog" aria-modal="true" aria-labelledby="modalSeguimientoTitulo" tabindex="-1">
        <div class="modal-header seguimiento-modal__header">
            <div>
                <span class="seguimiento-modal__eyebrow">Historia cl&iacute;nica</span>
                <h3 id="modalSeguimientoTitulo">Seguimiento de la historia cl&iacute;nica</h3>
            </div>
            <button type="button" class="modal-close" data-seguimiento-close aria-label="Cerrar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </div>
        <div class="modal-body seguimiento-modal__body" id="modalSeguimientoBody" aria-live="polite">
            <p class="notif-cargando">Selecciona una opci&oacute;n de seguimiento.</p>
        </div>
        <div class="modal-footer">
            <a class="btn btn-primary" id="modalSeguimientoCompleto" href="#" hidden>Abrir ficha m&eacute;dica completa</a>
            <button type="button" class="btn btn-secondary" data-seguimiento-close>Cerrar</button>
        </div>
    </div>
</div>

@push('scripts')
<script src="{{ asset('js/historias-seguimiento.js') }}" defer></script>
@endpush
