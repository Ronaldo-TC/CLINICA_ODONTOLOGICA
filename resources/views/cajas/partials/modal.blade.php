<div class="modal-backdrop" id="modalCaja">
    <div class="modal modal-lg cash-payment-modal" role="dialog" aria-modal="true" aria-labelledby="modalCajaTitulo">
        <form id="formCaja" class="cash-payment-form" data-store="{{ route('cajas.store') }}"
            data-cart="{{ route('cajas.carrito.store') }}" data-update="{{ route('cajas.update', '__ID__') }}"
            data-ficha="{{ route('cajas.buscar-ficha') }}" data-pacientes="{{ route('cajas.buscar-pacientes') }}">
            @csrf
            <input type="hidden" name="caja_id" id="formCajaId">
            <input type="hidden" name="tratamiento_id">

            <div class="modal-header cash-payment-modal__header">
                <div class="cash-payment-modal__heading">
                    <span class="cash-payment-modal__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="5" width="18" height="14" rx="2" />
                            <path d="M3 10h18M7 15h3" />
                        </svg>
                    </span>
                    <div>
                        <span class="cash-payment-modal__eyebrow">Caja · Registro de cobro</span>
                        <h3 id="modalCajaTitulo">Nuevo recibo</h3>
                        <p>Seleccione la ficha, revise los servicios y confirme el pago.</p>
                    </div>
                </div>
                <button type="button" class="modal-close" data-caja-close aria-label="Cerrar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path d="m6 6 12 12M18 6 6 18" />
                    </svg>
                </button>
            </div>

            <div class="modal-body cash-payment-modal__body">
                <div class="cash-payment-flow">
                    <section class="cash-payment-section" aria-labelledby="cash-payment-patient-title">
                        <header class="cash-payment-section__header">
                            <span class="cash-payment-section__step" aria-hidden="true">1</span>
                            <div>
                                <h4 id="cash-payment-patient-title">Paciente y ficha</h4>
                                <p>Encuentre la asignación y verifique a quién corresponde el cobro.</p>
                            </div>
                        </header>

                        <div class="cash-payment-section__body">
                            <div class="form-group">
                                <label for="caja-paciente-buscar">Buscar por CI o nombre del estudiante o paciente</label>
                                <div class="autocomplete-wrap" id="caja-paciente-busqueda">
                                    <input type="search" id="caja-paciente-buscar" class="form-control" maxlength="100"
                                        autocomplete="off" placeholder="Ej.: 1234567 o María Pérez" role="combobox"
                                        aria-autocomplete="list" aria-expanded="false" aria-controls="caja-paciente-resultados"
                                        aria-describedby="caja-paciente-buscar-ayuda">
                                    <div id="caja-paciente-resultados" class="autocomplete-dropdown" role="listbox"
                                        aria-label="Pacientes y fichas de admisión encontrados" hidden></div>
                                </div>
                                <small id="caja-paciente-buscar-ayuda">Escriba al menos dos caracteres y seleccione la ficha correcta.</small>
                                <p id="caja-paciente-buscar-estado" class="cash-payment-search-status" role="status" aria-live="polite"></p>
                            </div>

                            <div class="form-grid cash-payment-grid">
                                <div class="form-group">
                                    <label for="caja-ficha">Número de ficha de admisión <span class="req">*</span></label>
                                    <input type="number" id="caja-ficha" name="ficha" min="1" class="form-control" required
                                        aria-describedby="caja-ficha-ayuda">
                                    <small id="caja-ficha-ayuda">También puede ingresar directamente el número.</small>
                                </div>
                                <div class="form-group">
                                    <label for="caja-clinica">Clínica <span class="req">*</span></label>
                                    <select id="caja-clinica" name="clinica_id" class="form-control" required>
                                        <option value="">Seleccione una clínica</option>
                                        @foreach ($clinicas as $clinica)
                                            <option value="{{ $clinica->id }}">{{ $clinica->especialidad }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="cash-payment-selection" aria-label="Asignación seleccionada">
                                <div class="form-group">
                                    <label for="caja-estudiante">Estudiante designado</label>
                                    <input id="caja-estudiante" class="form-control" readonly placeholder="Se completará con la ficha">
                                </div>
                                <div class="form-group">
                                    <label for="caja-paciente">Paciente designado</label>
                                    <input id="caja-paciente" class="form-control" readonly placeholder="Se completará con la ficha">
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="cash-payment-section" id="caja-carrito-panel"
                        aria-labelledby="cash-payment-services-title">
                        <header class="cash-payment-section__header cash-payment-section__header--total">
                            <span class="cash-payment-section__step" aria-hidden="true">2</span>
                            <div>
                                <h4 id="cash-payment-services-title">Servicios autorizados</h4>
                                <p>Marque los tratamientos o estudios que se incluirán en este único recibo.</p>
                            </div>
                            <strong class="cash-payment-total" id="caja-carrito-total">Total: Bs 0.00</strong>
                        </header>
                        <div class="cash-payment-section__body cash-payment-section__body--table">
                            <div class="table-wrap">
                                <table class="cart-table">
                                    <thead>
                                        <tr>
                                            <th aria-label="Seleccionar"></th>
                                            <th>Tipo</th>
                                            <th>Concepto</th>
                                            <th>Clínica</th>
                                            <th>Saldo (Bs)</th>
                                        </tr>
                                    </thead>
                                    <tbody id="caja-carrito-items">
                                        <tr>
                                            <td colspan="5">Busque una ficha para cargar el plan aprobado.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>

                    <section class="cash-payment-section" aria-labelledby="cash-payment-details-title">
                        <header class="cash-payment-section__header">
                            <span class="cash-payment-section__step" data-payment-details-step aria-hidden="true">3</span>
                            <div>
                                <h4 id="cash-payment-details-title">Datos del pago</h4>
                                <p>Defina el medio de pago y revise los importes antes de guardar.</p>
                            </div>
                        </header>

                        <div class="cash-payment-section__body">
                            <div class="form-grid cash-payment-grid">
                                <div class="form-group">
                                    <label for="caja-tipo-pago">Medio de pago</label>
                                    <select id="caja-tipo-pago" name="tipo_pago" class="form-control">
                                        <option value="Efectivo">Efectivo</option>
                                        <option value="Transferencia">Transferencia</option>
                                        <option value="Tarjeta">Tarjeta</option>
                                        <option value="QR">QR</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-grid cash-payment-grid cash-payment-edit-grid caja-edicion">
                                <div class="form-group form-grid-full">
                                    <label for="caja-atencion">Tratamiento autorizado <span class="req">*</span></label>
                                    <select id="caja-atencion" name="tratamiento_realizado_id" class="form-control">
                                        <option value="">Busque primero la ficha</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="caja-recibo">Número de recibo</label>
                                    <input id="caja-recibo" name="recibo" type="number" class="form-control" readonly
                                        aria-describedby="caja-recibo-ayuda">
                                    <small id="caja-recibo-ayuda">Se asigna automáticamente al registrar el pago.</small>
                                </div>
                                <div class="form-group">
                                    <label for="caja-servicio">Servicio pagado</label>
                                    <select id="caja-servicio" name="tipo" class="form-control">
                                        <option value="tratamiento">Tratamiento clínico</option>
                                        <option value="radiologia">Estudio radiológico</option>
                                    </select>
                                </div>
                            </div>

                            <div class="cash-payment-amounts caja-edicion">
                                <div class="form-group">
                                    <label for="caja-costo-total">Costo autorizado (Bs)</label>
                                    <input id="caja-costo-total" class="form-control" readonly>
                                </div>
                                <div class="form-group">
                                    <label for="caja-anterior">Pagado anteriormente (Bs)</label>
                                    <input id="caja-anterior" class="form-control" readonly value="0.00">
                                </div>
                                <div class="form-group cash-payment-amounts__current">
                                    <label for="caja-cancelado">Pago de este recibo (Bs) <span class="req">*</span></label>
                                    <input id="caja-cancelado" name="cancelado" type="number" min="0" max="99999999.99"
                                        step="0.01" class="form-control" value="0">
                                </div>
                                <div class="form-group">
                                    <label for="caja-total-cancelado">Total pagado (Bs)</label>
                                    <input id="caja-total-cancelado" class="form-control" readonly value="0.00">
                                </div>
                                <div class="form-group">
                                    <label for="caja-saldo">Saldo pendiente (Bs)</label>
                                    <input id="caja-saldo" class="form-control" readonly>
                                </div>
                            </div>

                            <div class="form-grid cash-payment-grid caja-edicion">
                                <div class="form-group">
                                    <label for="caja-descripcion">Descripción</label>
                                    <input id="caja-descripcion" name="descripcion" class="form-control" maxlength="100"
                                        placeholder="Detalle opcional del pago">
                                </div>
                                <div class="form-group cash-payment-enabled">
                                    <span>Estado del recibo</span>
                                    <label class="cash-payment-switch">
                                        <input type="checkbox" name="habilitada" value="1" checked>
                                        <span>Recibo habilitado</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

                <p id="formCajaErrorText" class="form-error cash-payment-error" role="alert"></p>
            </div>

            <div class="modal-footer cash-payment-footer">
                <p class="cash-payment-footer__hint">Revise la ficha y el total antes de confirmar.</p>
                <div class="cash-payment-footer__actions">
                    <button type="button" class="btn btn-secondary" data-caja-close>Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="btnGuardarCaja">Guardar recibo</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="modalFacturaRegistrada"
    @if(session('factura_registrada'))
        data-factura-numero="{{ session('factura_registrada.numero') }}"
        data-factura-url="{{ session('factura_registrada.url') }}"
    @endif>
    <div class="modal cash-receipt-success" role="dialog" aria-modal="true"
        aria-labelledby="modalFacturaRegistradaTitulo">
        <div class="cash-receipt-success__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <path d="m5 12 4 4L19 6" />
            </svg>
        </div>
        <span class="cash-receipt-success__eyebrow">Pago completado</span>
        <h3 id="modalFacturaRegistradaTitulo">Factura lista para imprimir</h3>
        <p>El pago total fue registrado correctamente y el comprobante ya está disponible.</p>

        <div class="cash-receipt-success__number">
            <span>Número de factura</span>
            <strong id="facturaRegistradaNumero">—</strong>
        </div>

        <div class="cash-receipt-success__actions">
            <button type="button" class="btn btn-secondary" data-factura-close>Cerrar</button>
            <a href="#" class="btn btn-primary" id="facturaRegistradaImprimir" target="_blank" rel="noopener">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                    <path d="M6 14h12v8H6z" />
                </svg>
                Imprimir factura
            </a>
        </div>
    </div>
</div>

@push('scripts')
    <script src="{{ asset('js/caja-recibos.js') }}" defer></script>
@endpush
