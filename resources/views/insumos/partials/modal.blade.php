{{-- ============================================================
     MODAL DE INSUMO (crear / editar)
     ============================================================ --}}
<div class="modal-backdrop" id="modalInsumo">
    <div class="modal modal-lg" role="dialog" aria-modal="true"
        aria-labelledby="modalInsumoTitulo">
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

            <div class="modal-header">
                <h3 id="modalInsumoTitulo">Nuevo Insumo</h3>
                <button type="button" class="modal-close"
                    data-modal-close aria-label="Cerrar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </button>
            </div>

            <div class="modal-body">
                <div class="form-grid" style="grid-template-columns: repeat(2, 1fr);">
                    {{-- Clínica --}}
                    <div class="form-group">
                        <label for="clinica_id">
                            Clínica <span class="req">*</span>
                        </label>
                        <select id="clinica_id" name="clinica_id" class="form-control" required>
                            <option value="">Seleccione una clínica...</option>
                            @foreach ($clinicas as $c)
                            <option value="{{ $c->id }}">{{ $c->especialidad }}</option>
                            @endforeach
                        </select>
                        <span class="form-error" data-error-for="clinica_id"></span>
                    </div>

                    {{-- Tratamientos de la clínica --}}
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <div class="insumo-treatment-heading">
                            <label id="insumo-tratamientos-label">
                                Tratamientos que utilizan este insumo <span class="req">*</span>
                            </label>
                            <small id="insumo-tratamientos-actuales" class="form-hint" aria-live="polite">0 seleccionados</small>
                        </div>
                        <div id="insumo-tratamiento-list" class="insumo-treatment-list is-disabled"
                            role="group" aria-labelledby="insumo-tratamientos-label" aria-disabled="true">
                            <p class="insumo-treatment-empty">Primero seleccione una clínica.</p>
                        </div>
                        <span class="form-error" data-error-for="tratamiento_ids"></span>
                        <small class="form-hint">Seleccione todos los tratamientos en los que se puede solicitar. La cantidad y el stock mínimo se registran una sola vez y se comparten entre ellos.</small>
                    </div>

                    {{-- Nombre --}}
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label for="nombre">
                            Nombre del insumo <span class="req">*</span>
                        </label>
                        <input type="text" id="nombre" name="nombre"
                            class="form-control" required maxlength="100"
                            placeholder="Ej: Resina compuesta A2">
                        <span class="form-error" data-error-for="nombre"></span>
                    </div>

                    {{-- Cantidad numérica --}}
                    <div class="form-group">
                        <label for="cantidad_numerica">
                            Cantidad <span class="req">*</span>
                        </label>
                        <input type="number" id="cantidad_numerica" name="cantidad_numerica"
                            class="form-control" required min="0" step="0.01"
                            placeholder="0.00">
                        <span class="form-error" data-error-for="cantidad_numerica"></span>
                    </div>

                    {{-- Unidad --}}
                    <div class="form-group">
                        <label for="cantidad">Medida Volumétrica</label>
                        <input type="text" id="cantidad" name="cantidad"
                            class="form-control" maxlength="100"
                            placeholder="Ej: ml, cm³, gramos, unidades">
                        <span class="form-error" data-error-for="cantidad"></span>
                    </div>

                    {{-- Stock mínimo --}}
                    <div class="form-group">
                        <label for="stock_minimo">
                            Stock mínimo <span class="req">*</span>
                        </label>
                        <input type="number" id="stock_minimo" name="stock_minimo"
                            class="form-control" required min="0" step="0.01"
                            placeholder="0.00">
                        <span class="form-error" data-error-for="stock_minimo"></span>
                    </div>

                </div>

                {{-- Alerta general de errores --}}
                <div id="formInsumoError" class="alert alert-danger"
                    style="display:none; margin-top:18px;">
                    <span class="alert-icon">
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

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary"
                    data-modal-close>Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btnGuardarInsumo">
                    <span id="btnGuardarInsumoText">Guardar Insumo</span>
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script src="{{ asset('js/insumo-registro.js') }}" defer></script>
@endpush
