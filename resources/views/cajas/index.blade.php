@extends('layouts.app')

@section('title', 'Caja y Pagos')

@section('content')

<div class="dashboard-toolbar">
    <div class="toolbar-info">
        <span class="toolbar-dot live"></span>
        <span id="crud-total-label">{{ $registros->total() }} registros de caja</span>
    </div>
    <div class="toolbar-actions">
        <x-boton-reporte ruta="cajas.reporte" />
        @can('cajas.crear')
        <button type="button" class="btn btn-primary" id="btnNuevaCaja">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            Cobrar plan clínico
        </button>
        @endcan
    </div>
</div>

@include('cajas.partials.resumen-tratamientos', [
    'tratamientosPagadosCaja' => $tratamientosPagadosCaja,
    'tratamientosPendientesCaja' => $tratamientosPendientesCaja,
    'resumenTratamientosCaja' => $resumenTratamientosCaja,
])

@if($solicitudesRadiologicas->isNotEmpty())
<div class="card card--spaced">
    <div class="card-header"><h2>Estudios radiológicos autorizados · pendientes de pago</h2></div>
    <div class="card-body">
        <label for="buscar-pago-radiologico">Buscar por paciente, CI, estudiante o ficha</label>
        <input id="buscar-pago-radiologico" type="search" class="form-control" placeholder="Paciente, CI, estudiante o ficha">
    </div>
    <div class="table-wrap"><table>
        <thead><tr><th>Paciente / ficha</th><th>Estudiante</th><th>Clínica</th><th>Concepto exacto</th><th>Costo</th><th>Pagado</th><th>Saldo</th><th>Registrar pago</th></tr></thead>
        <tbody>
        @foreach($solicitudesRadiologicas as $solicitud)
            @php($pagoRadiologico = $solicitud->resumenPago())
            <tr data-pago-radiologico-row>
                <td>{{ $solicitud->paciente?->nombre_completo }}<br><small>@if($solicitud->historia_clinica_id) Ficha #{{ $solicitud->historiaClinica?->admision_id }} · @else Solicitud directa de Admisión · @endif CI {{ $solicitud->paciente?->ci }}</small></td>
                <td>@if($solicitud->historia_clinica_id){{ $solicitud->historiaClinica?->estudiante?->nombre_completo }}<br><small>CI {{ $solicitud->historiaClinica?->estudiante?->ci }}</small>@else Sin aprobación docente @endif</td>
                <td>{{ $solicitud->clinica?->especialidad }}</td>
                <td>{{ $solicitud->descripcion }}</td>
                <td>{{ $solicitud->costo_autorizado === null ? 'Por definir en Caja' : number_format($pagoRadiologico['autorizado'], 2).' Bs' }}</td>
                <td>{{ number_format($pagoRadiologico['pagado'], 2) }} Bs</td>
                <td>{{ $solicitud->costo_autorizado === null ? 'Por definir en Caja' : number_format($pagoRadiologico['saldo'], 2).' Bs' }}</td>
                <td>
                    @canany(['cajas.crear', 'cajas.gestionar'])
                    <form action="{{ route('cajas.solicitudes-radiologicas.pago', $solicitud) }}" method="POST" class="actions">
                        @csrf
                        @if($solicitud->costo_autorizado === null)
                        <input aria-label="Costo total autorizado por Caja" name="costo_autorizado" type="number" min="0.01" max="99999999.99" step="0.01" required placeholder="Definir costo" class="form-control">
                        @endif
                        <input aria-label="Monto a pagar" name="monto" type="number" min="0.01" max="{{ $solicitud->costo_autorizado === null ? '99999999.99' : $pagoRadiologico['saldo'] }}" step="0.01" required placeholder="Monto a pagar" class="form-control">
                        <select aria-label="Tipo de pago" name="tipo_pago" class="form-control">
                            <option value="Efectivo">Efectivo</option><option value="Transferencia">Transferencia</option><option value="Tarjeta">Tarjeta</option><option value="QR">QR</option>
                        </select>
                        <button class="btn btn-sm btn-primary" type="submit">Registrar pago</button>
                    </form>
                    @else
                        Consulta solamente
                    @endcanany
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
</div>
@push('scripts')
<script>
    document.getElementById('buscar-pago-radiologico')?.addEventListener('input', function () {
        const criterio = this.value.trim().toLocaleLowerCase();
        document.querySelectorAll('[data-pago-radiologico-row]').forEach(function (fila) {
            fila.hidden = !fila.textContent.toLocaleLowerCase().includes(criterio);
        });
    });
</script>
@endpush
@endif

@can('tratamientos.precios')
@include('cajas.partials.precios')
@endcan

<div class="card">
    <div class="card-header">
        <div>
            <h2>Historial de recibos</h2>
            <p class="card-meta">Detalle de los comprobantes emitidos y sus movimientos.</p>
        </div>
        <div class="card-header-actions">
            <span class="tabla-status" id="crud-status">
                <span class="dot"></span>
                <span id="crud-status-text">Cargando...</span>
            </span>
        </div>
    </div>

    <div class="card-body filter-card-body">
        <div class="form-grid">
            <div class="form-group">
                <label>Buscar</label>
                <input type="text" id="filtro-buscar" class="form-control"
                    placeholder="Paciente, CI o recibo..." autocomplete="off">
            </div>

            <div class="form-group">
                <label>Clínica</label>
                <select id="filtro-clinica" class="form-control">
                    <option value="">Todas las clínicas</option>
                    @foreach ($clinicas as $c)
                    <option value="{{ $c->id }}">{{ $c->especialidad }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label>Tipo de pago</label>
                <select id="filtro-tipo-pago" class="form-control">
                    <option value="">Todos</option>
                    @foreach ($tiposPago as $tp)
                    <option value="{{ $tp }}">{{ $tp }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label>Estado</label>
                <select id="filtro-estado" class="form-control">
                    <option value="">Todos</option>
                    <option value="1">Habilitadas</option>
                    <option value="0">Deshabilitadas</option>
                </select>
            </div>

            <div class="form-group">
                <label for="filtro-desde">Pago desde</label>
                <input type="date" id="filtro-desde" value="{{ request('desde') }}" class="form-control">
            </div>

            <div class="form-group">
                <label for="filtro-hasta">Pago hasta</label>
                <input type="date" id="filtro-hasta" value="{{ request('hasta') }}" class="form-control">
            </div>

            <div class="form-group">
                <label>&nbsp;</label>
                <button type="button" class="btn btn-secondary" id="btnLimpiarFiltros">
                    Limpiar
                </button>
            </div>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Recibo</th>
                    <th>Paciente</th>
                    <th>Tratamiento</th>
                    <th>Clínica</th>
                    <th>Costo</th>
                    <th>Pago del recibo</th>
                    <th>Total cancelado</th>
                    <th>Saldo</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody id="tbodyCajas">
                @include('cajas.partials.filas')
            </tbody>
        </table>
    </div>

    <div id="paginacionWrap">{{ $registros->links() }}</div>
</div>

@include('cajas.partials.modal')

@endsection

@push('scripts')
<script>
    (() => {
        'use strict';

        const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

        const URLS = {
            tabla: @json(route('cajas.tabla')),
            store: @json(route('cajas.store')),
            datos: (id) => `/cajas/${id}/datos`,
            update: (id) => `/cajas/${id}`,
            destroy: (id) => `/cajas/${id}`,
        };

        const $tbody = document.getElementById('tbodyCajas');
        const $pagWrap = document.getElementById('paginacionWrap');
        const $status = document.getElementById('crud-status');
        const $statusText = document.getElementById('crud-status-text');
        const $totalLabel = document.getElementById('crud-total-label');

        const $filtroBuscar = document.getElementById('filtro-buscar');
        const $filtroClinica = document.getElementById('filtro-clinica');
        const $filtroTipoPago = document.getElementById('filtro-tipo-pago');
        const $filtroEstado = document.getElementById('filtro-estado');
        const $filtroDesde = document.getElementById('filtro-desde');
        const $filtroHasta = document.getElementById('filtro-hasta');
        const $btnLimpiar = document.getElementById('btnLimpiarFiltros');

        let debounceTimer = null;
        let cargando = false;

        function toast(type, message) {
            const colores = {
                success: 'linear-gradient(135deg, #16a34a, #15803d)',
                error: 'linear-gradient(135deg, #dc2626, #b91c1c)',
                warning: 'linear-gradient(135deg, #f59e0b, #d97706)',
                info: 'linear-gradient(135deg, #06b6d4, #0891b2)',
            };
            const el = document.createElement('div');
            el.textContent = message;
            Object.assign(el.style, {
                position: 'fixed',
                bottom: '24px',
                right: '24px',
                padding: '13px 20px',
                borderRadius: '12px',
                background: colores[type] || colores.info,
                color: '#fff',
                font: '600 13.5px -apple-system, sans-serif',
                boxShadow: '0 10px 32px rgba(0,0,0,0.18)',
                zIndex: '3000',
                opacity: '0',
                transform: 'translateY(20px) scale(0.95)',
                transition: 'all 0.28s cubic-bezier(0.34, 1.56, 0.64, 1)',
                maxWidth: 'min(360px, calc(100vw - 32px))',
                wordBreak: 'break-word',
            });
            document.body.appendChild(el);
            requestAnimationFrame(() => {
                el.style.opacity = '1';
                el.style.transform = 'translateY(0) scale(1)';
            });
            setTimeout(() => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(20px) scale(0.95)';
                setTimeout(() => el.remove(), 300);
            }, window.NOTIFICATION_DURATION_MS ?? 5000);
        }

        function setStatus(state, text) {
            if (!$status) return;
            if (state === 'idle') {
                $status.classList.remove('visible');
                return;
            }
            $status.classList.add('visible');
            if ($statusText) $statusText.textContent = text || 'Cargando...';
        }

        function filtrarTratamientos(input) {
            const panel = input.closest('.cash-treatment-panel');
            if (!panel) return;

            const normalizar = (valor) => String(valor || '')
                .toLocaleLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '');
            const criterio = normalizar(input.value.trim());
            const tarjetas = Array.from(panel.querySelectorAll('[data-caja-treatment-card]'));
            let visibles = 0;

            tarjetas.forEach((tarjeta) => {
                const estudiante = normalizar(tarjeta.dataset.estudiante);
                const coincide = !criterio || estudiante.includes(criterio);
                tarjeta.hidden = !coincide;
                if (coincide) visibles++;
            });

            const contador = panel.querySelector('[data-caja-panel-count]');
            if (contador) contador.textContent = String(criterio ? visibles : tarjetas.length);

            panel.querySelector('[data-caja-search-empty]')?.classList.toggle(
                'is-hidden',
                !criterio || visibles > 0 || tarjetas.length === 0
            );
        }

        async function actualizarResumenTratamientos() {
            const actual = document.getElementById('cajas-tratamientos-split');
            if (!actual) return;

            try {
                const response = await fetch(window.location.href, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html',
                    },
                    credentials: 'same-origin',
                });
                if (!response.ok) return;

                const documentNuevo = new DOMParser().parseFromString(await response.text(), 'text/html');
                const resumenNuevo = documentNuevo.getElementById('cajas-tratamientos-split');
                if (resumenNuevo) actual.replaceWith(resumenNuevo);
            } catch (error) {
                console.error('[Cajas] No se pudo actualizar el resumen de tratamientos:', error);
            }
        }

        async function cargarTabla(page = 1) {
            if (cargando) return;
            cargando = true;

            setStatus('loading', 'Cargando...');
            $tbody?.classList.add('loading');

            const params = new URLSearchParams();
            if ($filtroBuscar?.value.trim()) params.set('buscar', $filtroBuscar.value.trim());
            if ($filtroClinica?.value) params.set('clinica_id', $filtroClinica.value);
            if ($filtroTipoPago?.value) params.set('tipo_pago', $filtroTipoPago.value);
            if ($filtroEstado?.value !== '') params.set('estado', $filtroEstado.value);
            if ($filtroDesde?.value) params.set('desde', $filtroDesde.value);
            if ($filtroHasta?.value) params.set('hasta', $filtroHasta.value);
            if (page > 1) params.set('page', page);

            try {
                const res = await fetch(`${URLS.tabla}?${params}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin',
                });

                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const data = await res.json();

                $tbody.innerHTML = data.filas || '';
                $pagWrap.innerHTML = data.paginacion || '';
                $totalLabel.textContent = `${data.total} registros de caja`;

                setStatus('idle');
            } catch (err) {
                console.error('[Cajas] Error:', err);
                $tbody.innerHTML = `
                <tr><td colspan="10">
                    <div class="empty-state"><p>Error al cargar cajas.</p></div>
                </td></tr>`;
                setStatus('error', 'Error al cargar');
            } finally {
                $tbody?.classList.remove('loading');
                cargando = false;
            }
        }

        $filtroBuscar?.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => cargarTabla(1), 300);
        });
        $filtroClinica?.addEventListener('change', () => cargarTabla(1));
        $filtroTipoPago?.addEventListener('change', () => cargarTabla(1));
        $filtroEstado?.addEventListener('change', () => cargarTabla(1));
        $filtroDesde?.addEventListener('change', () => cargarTabla(1));
        $filtroHasta?.addEventListener('change', () => cargarTabla(1));

        $btnLimpiar?.addEventListener('click', () => {
            $filtroBuscar.value = '';
            $filtroClinica.value = '';
            $filtroTipoPago.value = '';
            $filtroEstado.value = '';
            $filtroDesde.value = '';
            $filtroHasta.value = '';
            cargarTabla(1);
        });

        document.addEventListener('click', (e) => {
            const pagLink = e.target.closest('#paginacionWrap a');
            if (pagLink) {
                e.preventDefault();
                const url = new URL(pagLink.href, window.location.origin);
                const page = parseInt(url.searchParams.get('page') || '1', 10);
                cargarTabla(page);
                return;
            }

            const cobrarTratamiento = e.target.closest('[data-cobrar-tratamiento]');
            if (cobrarTratamiento) {
                CajaModal.abrirCrear({
                    ficha: cobrarTratamiento.dataset.ficha,
                    clinicaId: cobrarTratamiento.dataset.clinica,
                    paciente: cobrarTratamiento.dataset.paciente,
                });
                return;
            }

            if (e.target.closest('#btnNuevaCaja')) {
                CajaModal.abrirCrear();
                return;
            }

            const actionBtn = e.target.closest('[data-action]');
            if (!actionBtn) return;

            const action = actionBtn.dataset.action;
            const id = actionBtn.dataset.id;
            const nombre = actionBtn.dataset.nombre || 'esta caja';

            switch (action) {
                case 'editar':
                    abrirEdicion(id);
                    break;
                case 'eliminar':
                    eliminar(id, nombre);
                    break;
            }
        });

        document.addEventListener('input', (event) => {
            const filtro = event.target.closest('[data-payment-panel-filter]');
            if (filtro) filtrarTratamientos(filtro);
        });

        async function abrirEdicion(id) {
            setStatus('loading', 'Cargando datos...');

            try {
                const res = await fetch(URLS.datos(id), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin',
                });

                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const data = await res.json();
                CajaModal.abrirEdicion(data);
                setStatus('idle');
            } catch (err) {
                console.error('[Cajas] Error:', err);
                toast('error', 'No se pudieron cargar los datos.');
                setStatus('idle');
            }
        }

        async function eliminar(id, nombre) {
            if (!await window.confirmarEliminacion(nombre)) return;

            setStatus('loading', 'Eliminando...');

            try {
                const res = await fetch(URLS.destroy(id), {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': CSRF,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    credentials: 'same-origin',
                });

                const data = await res.json();

                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'Error al eliminar.');
                }

                toast('success', data.message || 'Caja eliminada.');
                cargarTabla(1);
            } catch (err) {
                console.error('[Cajas] Error:', err);
                toast('error', err.message || 'No se pudo eliminar.');
                setStatus('idle');
            }
        }

        window.addEventListener('caja:guardada', () => {
            void cargarTabla(1);
            void actualizarResumenTratamientos();
        });

        window.CajasLista = {
            cargar: cargarTabla,
            toast: toast
        };

    })();
</script>
@endpush
