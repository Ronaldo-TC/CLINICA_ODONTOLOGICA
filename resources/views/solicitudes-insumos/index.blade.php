@extends('layouts.app')

@section('title', 'Solicitudes de Insumos')

@section('content')

<div class="dashboard-toolbar">
    <div class="toolbar-info">
        <span class="toolbar-dot live"></span>
        <span id="crud-total-label">{{ $stats['pendientes'] + $stats['autorizadas'] + $stats['entregadas'] }} solicitudes</span>
    </div>
    <div class="toolbar-actions">
        <x-boton-reporte ruta="solicitudes-insumos.reporte" />
        <a href="{{ route('insumos.index') }}" class="btn btn-secondary">📦 Ver Catálogo</a>
        @can('solicitudes-insumos.crear')
        <button type="button" class="btn btn-primary" id="btnNuevaSolicitud">
            + Nueva Solicitud
        </button>
        @endcan
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon amber"><svg viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10" />
                <path d="M12 6v6l4 2" />
            </svg></div>
        <div class="stat-info">
            <div class="stat-value">{{ $stats['pendientes'] }}</div>
            <div class="stat-label">Pendientes</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon cyan"><svg viewBox="0 0 24 24">
                <path d="M22 11.08V12a10 10 0 11-5.93-9.14" />
                <polyline points="22 4 12 14.01 9 11.01" />
            </svg></div>
        <div class="stat-info">
            <div class="stat-value">{{ $stats['autorizadas'] }}</div>
            <div class="stat-label">Autorizadas</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon fuchsia"><svg viewBox="0 0 24 24">
                <path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg></div>
        <div class="stat-info">
            <div class="stat-value">{{ $stats['entregadas'] }}</div>
            <div class="stat-label">Entregadas</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon teal"><svg viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10" />
                <line x1="15" y1="9" x2="9" y2="15" />
                <line x1="9" y1="9" x2="15" y2="15" />
            </svg></div>
        <div class="stat-info">
            <div class="stat-value">{{ $stats['rechazadas'] }}</div>
            <div class="stat-label">Rechazadas</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Solicitudes de Insumos</h2>
        <span class="tabla-status" id="crud-status"><span class="dot"></span><span id="crud-status-text">Cargando...</span></span>
    </div>

    <div class="card-body" style="padding-bottom: 14px;">
        <div class="form-grid">
            <div class="form-group">
                <label>Buscar</label>
                <input type="text" id="filtro-buscar" class="form-control" placeholder="N.º, CI, estudiante, paciente o tratamiento..." autocomplete="off">
            </div>
            <div class="form-group">
                <label>Estado</label>
                <select id="filtro-estado" class="form-control">
                    <option value="">Todos</option>
                    <option value="pendiente">Pendientes</option>
                    <option value="autorizado">Autorizadas</option>
                    <option value="aprobado">Aprobadas por Insumos</option>
                    <option value="entregado">Entregadas</option>
                    <option value="parcial">Entrega parcial</option>
                    <option value="rechazado">Rechazadas</option>
                </select>
            </div>
            <div class="form-group">
                <label>Clínica</label>
                <select id="filtro-clinica" class="form-control">
                    <option value="">Todas</option>
                    @foreach ($clinicas as $c)
                    <option value="{{ $c->id }}">{{ $c->especialidad }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="filtro-desde">Solicitada desde</label>
                <input type="date" id="filtro-desde" value="{{ request('desde') }}" class="form-control">
            </div>
            <div class="form-group">
                <label for="filtro-hasta">Solicitada hasta</label>
                <input type="date" id="filtro-hasta" value="{{ request('hasta') }}" class="form-control">
            </div>
            <div class="form-group">
                <label>&nbsp;</label>
                <button type="button" class="btn btn-secondary" id="btnLimpiarFiltros">Limpiar</button>
            </div>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Solicitud</th>
                    <th>Solicitante y paciente</th>
                    <th>Atención</th>
                    <th>Insumos</th>
                    <th>Estado</th>
                    <th>Responsables</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody id="tbodySolicitudes">
                @include('solicitudes-insumos.partials.filas')
            </tbody>
        </table>
    </div>

    <div id="paginacionWrap">{{ $registros->links() }}</div>
</div>

@include('solicitudes-insumos.partials.modal')
@include('solicitudes-insumos.partials.modal-designado')
@include('solicitudes-insumos.partials.modal-entregar')
@include('solicitudes-insumos.partials.modal-detalle')

@endsection

@push('scripts')
<script>
    (() => {
        'use strict';

        const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const BASE = @json(url('solicitudes-insumos'));

        const URLS = {
            tabla: @json(route('solicitudes-insumos.tabla')),
            store: @json(route('solicitudes-insumos.store')),
            datos: (id) => `${BASE}/${id}/datos`,
            update: (id) => `${BASE}/${id}`,
            destroy: (id) => `${BASE}/${id}`,
            autorizar: (id) => `${BASE}/${id}/autorizar`,
            aprobar: (id) => `${BASE}/${id}/aprobar`,
            rechazar: (id) => `${BASE}/${id}/rechazar`,
            entregar: (id) => `${BASE}/${id}/entregar`,
        };

        const $tbody = document.getElementById('tbodySolicitudes');
        const $pagWrap = document.getElementById('paginacionWrap');
        const $status = document.getElementById('crud-status');
        const $statusText = document.getElementById('crud-status-text');
        const $totalLabel = document.getElementById('crud-total-label');
        const $detalleModal = document.getElementById('modalDetalleSolicitud');
        const $detalleCargando = document.getElementById('detalleSolicitudCargando');
        const $detalleError = document.getElementById('detalleSolicitudError');
        const $detalleContenido = document.getElementById('detalleSolicitudContenido');

        const $filtroBuscar = document.getElementById('filtro-buscar');
        const $filtroEstado = document.getElementById('filtro-estado');
        const $filtroClinica = document.getElementById('filtro-clinica');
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
            }, 3200);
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

        async function cargarTabla(page = 1) {
            if (cargando) return;
            cargando = true;
            setStatus('loading', 'Cargando...');
            $tbody?.classList.add('loading');

            const params = new URLSearchParams();
            if ($filtroBuscar?.value.trim()) params.set('buscar', $filtroBuscar.value.trim());
            if ($filtroEstado?.value) params.set('estado', $filtroEstado.value);
            if ($filtroClinica?.value) params.set('clinica_id', $filtroClinica.value);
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
                if (!res.ok) throw new Error();
                const data = await res.json();
                $tbody.innerHTML = data.filas || '';
                $pagWrap.innerHTML = data.paginacion || '';
                $totalLabel.textContent = `${data.total} solicitudes`;
                setStatus('idle');
            } catch (err) {
                console.error('[Solicitudes] Error:', err);
                $tbody.innerHTML = `<tr><td colspan="7"><div class="empty-state"><p>Error al cargar.</p></div></td></tr>`;
                setStatus('error', 'Error');
            } finally {
                $tbody?.classList.remove('loading');
                cargando = false;
            }
        }

        $filtroBuscar?.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => cargarTabla(1), 300);
        });
        $filtroEstado?.addEventListener('change', () => cargarTabla(1));
        $filtroClinica?.addEventListener('change', () => cargarTabla(1));
        $filtroDesde?.addEventListener('change', () => cargarTabla(1));
        $filtroHasta?.addEventListener('change', () => cargarTabla(1));
        $btnLimpiar?.addEventListener('click', () => {
            $filtroBuscar.value = '';
            $filtroEstado.value = '';
            $filtroClinica.value = '';
            $filtroDesde.value = '';
            $filtroHasta.value = '';
            cargarTabla(1);
        });

        document.addEventListener('click', async (e) => {
            const pagLink = e.target.closest('#paginacionWrap a');
            if (pagLink) {
                e.preventDefault();
                const url = new URL(pagLink.href, window.location.origin);
                cargarTabla(parseInt(url.searchParams.get('page') || '1', 10));
                return;
            }

            if (e.target.closest('#btnNuevaSolicitud')) {
                @if(auth()->user()->hasAnyRole(['estudiante', 'interno']))
                SolicitudDesignado.abrir();
                @else
                SolicitudModal.abrirCrear();
                @endif
                return;
            }

            const actionBtn = e.target.closest('[data-action]');
            if (!actionBtn) return;

            const action = actionBtn.dataset.action;
            const id = actionBtn.dataset.id;

            switch (action) {
                case 'ver':
                    await abrirDetalle(id);
                    break;
                case 'editar':
                    abrirEdicion(id);
                    break;
                case 'eliminar':
                    eliminar(id);
                    break;
                case 'autorizar':
                    await accion(id, 'autorizar', '¿Autorizar esta solicitud?');
                    break;
                case 'aprobar':
                    await accion(id, 'aprobar', '¿Aprobar esta solicitud en Insumos?');
                    break;
                case 'rechazar':
                    await rechazar(id);
                    break;
                case 'entregar':
                    await abrirEntregar(id);
                    break;
            }
        });

        function asignarTexto(id, value, fallback = '—') {
            const element = document.getElementById(id);
            if (element) element.textContent = value || fallback;
        }

        function formatearCantidad(value) {
            return new Intl.NumberFormat('es-BO', {maximumFractionDigits: 2}).format(Number(value || 0));
        }

        function formatearFecha(value) {
            if (!value) return '';
            const date = new Date(value);
            if (Number.isNaN(date.getTime())) return '';

            return new Intl.DateTimeFormat('es-BO', {
                day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit',
            }).format(date);
        }

        function nombrePaciente(paciente) {
            if (!paciente) return 'Sin paciente vinculado';

            return paciente.nombre_completo
                || [paciente.nombre, paciente.apellido_paterno, paciente.apellido_materno].filter(Boolean).join(' ')
                || 'Sin paciente vinculado';
        }

        function configurarEstado(estado) {
            const estados = {
                pendiente: {label: 'Pendiente de docente', color: 'warning', next: 'El docente debe revisar la solicitud.', completed: 0, current: 1},
                autorizado: {label: 'Pendiente de Insumos', color: 'info', next: 'El área de Insumos debe aprobar la solicitud.', completed: 1, current: 2},
                aprobado: {label: 'Aprobada por Insumos', color: 'success', next: 'La solicitud está lista para entregar.', completed: 2, current: 3},
                parcial: {label: 'Entrega parcial', color: 'info', next: 'Aún existen cantidades pendientes de entrega.', completed: 2, current: 3},
                entregado: {label: 'Entregada', color: 'success', next: 'El proceso de entrega está completado.', completed: 3, current: -1},
                rechazado: {label: 'Rechazada', color: 'danger', next: 'La solicitud requiere corrección antes de continuar.', completed: 0, current: -1},
                cancelado: {label: 'Cancelada', color: 'muted', next: 'El proceso fue cancelado.', completed: 0, current: -1},
            };

            return estados[estado] || {label: estado || 'Sin estado', color: 'muted', next: 'Solicitud en seguimiento.', completed: 0, current: -1};
        }

        function renderizarPasos(registro, estado) {
            const pasos = [
                ['Solicitud', formatearFecha(registro.created_at) || 'Registrada'],
                ['Docente', formatearFecha(registro.fecha_autorizacion) || 'Pendiente de autorización'],
                ['Insumos', formatearFecha(registro.fecha_aprobacion) || 'Pendiente de aprobación'],
                ['Entrega', registro.estado === 'entregado' ? 'Entrega completada' : (registro.estado === 'parcial' ? 'Entrega parcial' : 'Pendiente de entrega')],
            ];
            const container = document.getElementById('detalleSolicitudPasos');
            container.replaceChildren(...pasos.map(([title, description], index) => {
                const step = document.createElement('article');
                step.className = 'solicitud-progress-step';
                if (index <= estado.completed) step.classList.add('is-complete');
                if (index === estado.current) step.classList.add('is-current');
                const strong = document.createElement('strong');
                strong.textContent = title;
                const small = document.createElement('small');
                small.textContent = description;
                step.append(strong, small);

                return step;
            }));
        }

        function celdaTexto(value, className = '') {
            const cell = document.createElement('td');
            if (className) cell.className = className;
            cell.textContent = value;

            return cell;
        }

        function renderizarInsumos(detalles) {
            const tbody = document.getElementById('detalleSolicitudInsumos');
            const rows = detalles.map(detalle => {
                const row = document.createElement('tr');
                const nameCell = document.createElement('td');
                const name = document.createElement('strong');
                name.textContent = detalle.insumo_nombre || 'Insumo';
                const unit = document.createElement('small');
                unit.className = 'solicitud-list-meta';
                unit.textContent = detalle.unidad ? `Unidad: ${detalle.unidad}` : 'Sin unidad registrada';
                nameCell.append(name, document.createElement('br'), unit);

                const pendingCell = celdaTexto(formatearCantidad(detalle.cantidad_pendiente));
                if (Number(detalle.cantidad_pendiente) > 0) {
                    pendingCell.classList.add('is-pending');
                }

                row.append(
                    nameCell,
                    celdaTexto(formatearCantidad(detalle.cantidad_solicitada)),
                    celdaTexto(formatearCantidad(detalle.cantidad_entregada)),
                    celdaTexto(formatearCantidad(detalle.cantidad_utilizada)),
                    pendingCell,
                    celdaTexto(formatearCantidad(detalle.stock_actual)),
                );

                return row;
            });

            if (!rows.length) {
                const row = document.createElement('tr');
                const cell = celdaTexto('La solicitud no tiene insumos registrados.');
                cell.colSpan = 6;
                cell.className = 'empty-state';
                row.append(cell);
                rows.push(row);
            }

            tbody.replaceChildren(...rows);
            asignarTexto('detalleSolicitudTotalInsumos', `${detalles.length} ${detalles.length === 1 ? 'insumo' : 'insumos'}`);
        }

        function poblarDetalle(data) {
            const registro = data.registro;
            const historia = registro.historia_clinica || registro.tratamiento_realizado?.historia_clinica;
            const tratamiento = registro.tratamiento || registro.tratamiento_realizado?.tratamiento;
            const estado = configurarEstado(registro.estado);
            const estadoBadge = document.getElementById('detalleSolicitudEstado');

            asignarTexto('detalleSolicitudTitulo', `Solicitud #${registro.id}`);
            estadoBadge.textContent = estado.label;
            estadoBadge.className = `badge badge-${estado.color}`;
            asignarTexto('detalleSolicitudEstudiante', registro.estudiante?.nombre_completo);
            asignarTexto('detalleSolicitudEstudianteCi', registro.estudiante?.ci ? `CI ${registro.estudiante.ci}` : '', '');
            asignarTexto('detalleSolicitudPaciente', nombrePaciente(historia?.paciente));
            asignarTexto('detalleSolicitudFicha', historia?.admision_id ? `Ficha #${historia.admision_id}` : 'Sin ficha vinculada');
            asignarTexto('detalleSolicitudClinica', registro.clinica?.especialidad);
            asignarTexto('detalleSolicitudTratamiento', tratamiento?.nombre || 'Sin tratamiento vinculado');
            asignarTexto('detalleSolicitudPieza', registro.pieza ? `Pieza ${registro.pieza}` : 'Sin pieza específica');
            asignarTexto('detalleSolicitudFecha', formatearFecha(registro.created_at) || 'Sin fecha registrada');
            asignarTexto('detalleSolicitudSiguientePaso', estado.next);
            asignarTexto('detalleSolicitudDocente', registro.docente?.nombre_completo || 'Pendiente');
            asignarTexto('detalleSolicitudFechaAutorizacion', formatearFecha(registro.fecha_autorizacion) || 'Sin autorización registrada');
            asignarTexto('detalleSolicitudEncargado', registro.encargado?.nombre_completo || 'Pendiente');
            asignarTexto('detalleSolicitudFechaAprobacion', formatearFecha(registro.fecha_aprobacion) || 'Sin aprobación registrada');

            const rechazo = document.getElementById('detalleSolicitudRechazo');
            rechazo.style.display = registro.motivo_rechazo ? 'grid' : 'none';
            asignarTexto('detalleSolicitudMotivoRechazo', registro.motivo_rechazo, 'Sin motivo registrado');
            renderizarPasos(registro, estado);
            renderizarInsumos(data.detalles || []);

            document.getElementById('detalleSolicitudPagina').href = `${BASE}/${registro.id}`;
            $detalleCargando.style.display = 'none';
            $detalleError.style.display = 'none';
            $detalleContenido.style.display = 'block';
        }

        function cerrarDetalle() {
            $detalleModal.classList.remove('open');
            document.body.classList.remove('modal-open');
            document.body.style.overflow = '';
        }

        async function abrirDetalle(id) {
            $detalleCargando.style.display = 'grid';
            $detalleError.style.display = 'none';
            $detalleContenido.style.display = 'none';
            asignarTexto('detalleSolicitudTitulo', `Solicitud #${id}`);
            document.getElementById('detalleSolicitudEstado').className = 'badge badge-muted';
            asignarTexto('detalleSolicitudEstado', 'Cargando');
            document.getElementById('detalleSolicitudPagina').href = `${BASE}/${id}`;
            $detalleModal.classList.add('open');
            document.body.classList.add('modal-open');
            document.body.style.overflow = 'hidden';

            try {
                const response = await fetch(URLS.datos(id), {
                    headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                    credentials: 'same-origin',
                });
                const data = await response.json();
                if (!response.ok || !data.success) throw new Error(data.message || 'No se pudo cargar la solicitud.');
                poblarDetalle(data);
            } catch (error) {
                $detalleCargando.style.display = 'none';
                $detalleContenido.style.display = 'none';
                $detalleError.textContent = error.message || 'No se pudo cargar la solicitud.';
                $detalleError.style.display = 'flex';
            }
        }

        $detalleModal?.addEventListener('click', event => {
            if (event.target === $detalleModal || event.target.closest('[data-detalle-close]')) cerrarDetalle();
        });

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && $detalleModal?.classList.contains('open')) cerrarDetalle();
        });

        async function abrirEdicion(id) {
            setStatus('loading', 'Cargando...');
            try {
                const res = await fetch(URLS.datos(id), {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin',
                });
                const data = await res.json();
                if (data.registro.historia_clinica_id && !data.registro.sesion_atencion_id) {
                    SolicitudDesignado.abrir(data.registro.historia_clinica_id, data);
                } else {
                    SolicitudModal.abrirEdicion(data);
                }
                setStatus('idle');
            } catch (err) {
                toast('error', 'No se pudo cargar.');
                setStatus('idle');
            }
        }

        async function accion(id, endpoint, msg) {
            if (!confirm(msg)) return;
            try {
                const res = await fetch(URLS[endpoint](id), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message);
                toast('success', data.message);
                cargarTabla(1);
            } catch (err) {
                toast('error', err.message || 'Error');
            }
        }

        async function rechazar(id) {
            const motivo = prompt('Motivo del rechazo:');
            if (motivo === null) return;
            try {
                const res = await fetch(URLS.rechazar(id), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        motivo
                    }),
                    credentials: 'same-origin',
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message);
                toast('success', data.message);
                cargarTabla(1);
            } catch (err) {
                toast('error', err.message || 'Error');
            }
        }

        async function abrirEntregar(id) {
            try {
                const res = await fetch(URLS.datos(id), {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin',
                });
                const data = await res.json();
                SolicitudEntregarModal.abrir(data);
            } catch (err) {
                toast('error', 'No se pudo cargar.');
            }
        }

        async function eliminar(id) {
            if (!await window.confirmarEliminacion(`Solicitud #${id}`)) return;
            try {
                const res = await fetch(URLS.destroy(id), {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': CSRF,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message);
                toast('success', data.message);
                cargarTabla(1);
            } catch (err) {
                toast('error', err.message || 'Error');
            }
        }

        window.addEventListener('solicitud:guardada', () => cargarTabla(1));
        window.SolicitudesLista = {
            cargar: cargarTabla,
            toast: toast
        };
    })();
</script>
@endpush
