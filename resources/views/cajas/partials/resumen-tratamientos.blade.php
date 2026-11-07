<section class="cash-treatment-summary" id="cajas-tratamientos-split" aria-labelledby="cajas-tratamientos-title">
    <header class="cash-treatment-summary__header">
        <div>
            <span class="cash-treatment-summary__eyebrow">Control de cobros</span>
            <h2 id="cajas-tratamientos-title">Recibos y pagos pendientes</h2>
            <p>Cada cobro aparece como un solo recibo, aunque incluya varios servicios.</p>
        </div>
    </header>

    <div class="cash-treatment-metrics" aria-label="Resumen de cobros">
        <div class="cash-treatment-metric cash-treatment-metric--success">
            <span>Recibos emitidos</span>
            <strong>{{ $resumenTratamientosCaja['pagados'] }}</strong>
        </div>
        <div class="cash-treatment-metric cash-treatment-metric--warning">
            <span>Tratamientos pendientes</span>
            <strong>{{ $resumenTratamientosCaja['pendientes'] }}</strong>
        </div>
        <div class="cash-treatment-metric">
            <span>Total cobrado</span>
            <strong>Bs {{ number_format($resumenTratamientosCaja['total_pagado'], 2) }}</strong>
        </div>
        <div class="cash-treatment-metric cash-treatment-metric--danger">
            <span>Saldo por cobrar</span>
            <strong>Bs {{ number_format($resumenTratamientosCaja['saldo_pendiente'], 2) }}</strong>
        </div>
    </div>

    <div class="cash-treatment-split">
        <section class="cash-treatment-panel cash-treatment-panel--pagado" id="caja-panel-pagados"
            aria-labelledby="caja-panel-pagados-title">
            <header class="cash-treatment-panel__header">
                <span class="cash-treatment-panel__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M6 2h9l4 4v16H6z" />
                        <path d="M14 2v5h5M9 12h6M9 16h6" />
                    </svg>
                </span>
                <div>
                    <div class="cash-treatment-panel__title-row">
                        <h3 id="caja-panel-pagados-title">Recibos pagados</h3>
                        <span class="cash-treatment-panel__count" data-caja-panel-count>{{ $recibosPagadosCaja->count() }}</span>
                    </div>
                    <p>Un recibo por transacción, con todos sus servicios agrupados.</p>
                </div>
            </header>

            <label class="cash-treatment-search" for="filtro-tratamientos-pagados">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="8" />
                    <path d="m21 21-4.35-4.35" />
                </svg>
                <span class="sr-only">Buscar recibos por CI o nombre del estudiante</span>
                <input type="search" id="filtro-tratamientos-pagados" class="form-control"
                    placeholder="Buscar por CI o nombre del estudiante..." autocomplete="off"
                    data-payment-panel-filter>
            </label>

            <div class="cash-treatment-list">
                @forelse ($recibosPagadosCaja as $item)
                    @php
                        $recibo = $item['recibo'];
                        $paciente = $item['paciente'];
                        $historia = $item['historia'];
                        $servicios = $item['servicios'];
                        $cantidadServicios = $servicios->count();
                        $pacienteNombre = $paciente?->nombre_completo ?: ($recibo->paciente_nombre_completo ?: 'Paciente no disponible');
                        $pacienteCi = $paciente?->ci ?: ($recibo->ci ?: '—');
                        $estudiantes = $item['estudiantes']->pluck('nombre_completo')->implode(', ');
                    @endphp
                    <article class="cash-treatment-item cash-receipt-item" data-caja-treatment-card
                        data-payment-state="pagado" data-receipt-id="{{ $recibo->id }}"
                        data-estudiante="{{ $item['estudiante_busqueda'] }}">
                        <div class="cash-treatment-item__top">
                            <div class="cash-treatment-item__identity">
                                <span class="cash-treatment-item__avatar" aria-hidden="true">
                                    {{ $paciente?->iniciales ?? 'PA' }}
                                </span>
                                <div>
                                    <strong>{{ $pacienteNombre }}</strong>
                                    <span>CI {{ $pacienteCi }} · Ficha #{{ $historia?->admision_id ?? '—' }}</span>
                                </div>
                            </div>
                            <span class="badge badge-success">
                                {{ $cantidadServicios > 1 ? 'Pago conjunto' : 'Pago individual' }}
                            </span>
                        </div>

                        <div class="cash-receipt-item__meta">
                            <div>
                                <span>Recibo</span>
                                <strong>#{{ $recibo->recibo }}</strong>
                            </div>
                            <div>
                                <span>Fecha</span>
                                <strong>{{ $recibo->created_at?->format('d/m/Y H:i') ?? '—' }}</strong>
                            </div>
                            <div>
                                <span>Forma de pago</span>
                                <strong>{{ $recibo->tipo_pago ?: 'No especificada' }}</strong>
                            </div>
                        </div>

                        <div class="cash-receipt-services" aria-label="Servicios del recibo {{ $recibo->recibo }}">
                            <div class="cash-receipt-services__heading">
                                <strong>{{ $cantidadServicios }} {{ $cantidadServicios === 1 ? 'servicio incluido' : 'servicios incluidos' }}</strong>
                                <span>{{ $estudiantes ?: 'Sin estudiante designado' }}</span>
                            </div>
                            @foreach ($servicios as $servicio)
                                <div class="cash-receipt-service" data-receipt-service>
                                    <span class="cash-receipt-service__type">{{ $servicio['tipo'] }}</span>
                                    <div>
                                        <strong>{{ $servicio['concepto'] }}</strong>
                                        <span>{{ $servicio['clinica'] ?: 'Clínica no especificada' }}</span>
                                    </div>
                                    <strong class="cash-receipt-service__amount">Bs {{ number_format($servicio['importe'], 2) }}</strong>
                                </div>
                            @endforeach
                        </div>

                        <div class="cash-receipt-item__footer">
                            <div>
                                <span>Total del recibo</span>
                                <strong>Bs {{ number_format((float) $recibo->cancelado, 2) }}</strong>
                            </div>
                            <a href="{{ route('cajas.recibo', $recibo) }}" class="btn btn-sm btn-primary"
                                target="_blank" rel="noopener" aria-label="Imprimir recibo {{ $recibo->recibo }}">
                                <x-icono nombre="imprimir" /> Imprimir recibo
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="cash-treatment-empty" data-caja-panel-empty>
                        <span aria-hidden="true">✓</span>
                        <p>Todavía no existen recibos pagados.</p>
                    </div>
                @endforelse

                <div class="cash-treatment-empty is-hidden" data-caja-search-empty>
                    <span aria-hidden="true">⌕</span>
                    <p>No hay recibos que coincidan con este estudiante.</p>
                </div>
            </div>
        </section>

        <section class="cash-treatment-panel cash-treatment-panel--pendiente" id="caja-panel-pendientes"
            aria-labelledby="caja-panel-pendientes-title">
            <header class="cash-treatment-panel__header">
                <span class="cash-treatment-panel__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 7v5l3 2" />
                    </svg>
                </span>
                <div>
                    <div class="cash-treatment-panel__title-row">
                        <h3 id="caja-panel-pendientes-title">Faltan pagar</h3>
                        <span class="cash-treatment-panel__count" data-caja-panel-count>{{ $solicitudesPendientesCaja->count() }}</span>
                    </div>
                    <p>Una solicitud por estudiante, paciente y ficha.</p>
                </div>
            </header>

            <label class="cash-treatment-search" for="filtro-tratamientos-pendientes">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="8" />
                    <path d="m21 21-4.35-4.35" />
                </svg>
                <span class="sr-only">Buscar tratamientos pendientes por CI o nombre del estudiante</span>
                <input type="search" id="filtro-tratamientos-pendientes" class="form-control"
                    placeholder="Buscar por CI o nombre del estudiante..." autocomplete="off"
                    data-payment-panel-filter>
            </label>

            <div class="cash-treatment-list">
                @forelse ($solicitudesPendientesCaja as $solicitud)
                    @php
                        $historia = $solicitud['historia'];
                        $paciente = $solicitud['paciente'];
                        $estudiante = $solicitud['estudiante'];
                        $tratamientos = $solicitud['tratamientos'];
                        $cantidadTratamientos = $tratamientos->count();
                    @endphp
                    <article class="cash-treatment-item cash-payment-request-item" data-caja-treatment-card
                        data-payment-request-card data-payment-state="pendiente"
                        data-payment-request-patient="{{ $paciente?->id }}"
                        data-estudiante="{{ trim(($estudiante?->ci ?? '').' '.($estudiante?->nombre_completo ?? '')) }}">
                        <div class="cash-treatment-item__top">
                            <div class="cash-treatment-item__identity">
                                <span class="cash-treatment-item__avatar" aria-hidden="true">
                                    {{ $paciente?->iniciales ?? 'PA' }}
                                </span>
                                <div>
                                    <strong>{{ $paciente?->nombre_completo ?? 'Paciente no disponible' }}</strong>
                                    <span>CI {{ $paciente?->ci ?? '—' }} · Ficha #{{ $historia?->admision_id ?? '—' }}</span>
                                </div>
                            </div>
                            <span class="badge {{ $solicitud['pagado'] > 0 ? 'badge-warning' : 'badge-danger' }}">
                                {{ $cantidadTratamientos }} {{ $cantidadTratamientos === 1 ? 'tratamiento' : 'tratamientos' }}
                            </span>
                        </div>

                        <div class="cash-receipt-services" aria-label="Tratamientos pendientes de la ficha {{ $historia?->admision_id }}">
                            <div class="cash-receipt-services__heading">
                                <strong>{{ $cantidadTratamientos === 1 ? 'Tratamiento solicitado' : 'Tratamientos de la misma solicitud' }}</strong>
                                <span>{{ $estudiante?->nombre_completo ?? 'Sin estudiante designado' }}</span>
                            </div>
                            @foreach ($tratamientos as $item)
                                @php
                                    $tratamiento = $item['tratamiento'];
                                    $pago = $item['pago'];
                                @endphp
                                <div class="cash-receipt-service cash-payment-request-service" data-request-treatment>
                                    <span class="cash-receipt-service__type">Tratamiento</span>
                                    <div>
                                        <strong>{{ $tratamiento->tratamiento?->nombre ?? 'Tratamiento sin nombre' }}</strong>
                                        <span>{{ $tratamiento->clinica?->especialidad ?? 'Clínica no disponible' }}</span>
                                    </div>
                                    <strong class="cash-receipt-service__amount">Bs {{ number_format($pago['saldo'], 2) }}</strong>
                                </div>
                            @endforeach
                        </div>

                        <progress class="cash-treatment-progress" max="{{ max($solicitud['costo'], 0.01) }}"
                            value="{{ min($solicitud['pagado'], max($solicitud['costo'], 0.01)) }}">
                            {{ $solicitud['costo'] > 0 ? round(($solicitud['pagado'] / $solicitud['costo']) * 100) : 0 }}%
                        </progress>

                        <dl class="cash-treatment-item__amounts">
                            <div><dt>Costo conjunto</dt><dd>Bs {{ number_format($solicitud['costo'], 2) }}</dd></div>
                            <div><dt>Pagado</dt><dd>Bs {{ number_format($solicitud['pagado'], 2) }}</dd></div>
                            <div><dt>Saldo conjunto</dt><dd class="is-pending">Bs {{ number_format($solicitud['saldo'], 2) }}</dd></div>
                        </dl>

                        @canany(['cajas.crear', 'cajas.gestionar'])
                            <button type="button" class="btn btn-sm btn-primary cash-treatment-item__pay"
                                data-cobrar-tratamiento data-ficha="{{ $historia?->admision_id }}"
                                data-clinica="{{ $solicitud['clinica_id'] }}"
                                data-paciente="{{ $paciente?->nombre_completo }}">
                                Cobrar solicitud
                            </button>
                        @endcanany
                    </article>
                @empty
                    <div class="cash-treatment-empty" data-caja-panel-empty>
                        <span aria-hidden="true">○</span>
                    <p>No existen solicitudes con tratamientos pendientes.</p>
                    </div>
                @endforelse

                <div class="cash-treatment-empty is-hidden" data-caja-search-empty>
                    <span aria-hidden="true">⌕</span>
                    <p>No hay solicitudes que coincidan con este estudiante.</p>
                </div>
            </div>
        </section>
    </div>
</section>
