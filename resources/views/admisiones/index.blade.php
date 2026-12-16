@extends('layouts.app')

@section('title', 'Gestión de Admisiones')
@section('page-title', 'Admisiones')
@section('page-subtitle', 'Registro, evaluación inicial y derivación de pacientes')

@section('content')

<div class="admisiones-shell">
<section class="admisiones-summary" aria-labelledby="admisiones-summary-title">
    <div class="admisiones-summary-copy">
        <span class="admisiones-summary-icon" aria-hidden="true">
            <x-icono nombre="ficha" />
        </span>
        <div>
            <h2 id="admisiones-summary-title">Admisiones de pacientes</h2>
            <p id="crud-total-label">{{ $registros->total() }} admisiones registradas</p>
        </div>
    </div>
    <div class="admisiones-toolbar" aria-label="Acciones de admisiones">
        <x-boton-reporte ruta="admisiones.reporte" />
        <!-- <div class="admision-odontograma-preview">
            <canvas
                id="admision-odontograma-canvas"
                data-model-url="{{ asset('models/odontograma.glb') }}"
                aria-label="Vista previa interactiva del odontograma 3D">
            </canvas>
            <span id="admision-odontograma-status" role="status">Preparando odontograma 3D...</span>
            <button type="button" class="admision-odontograma-expand" id="abrir-odontograma-3d"
                aria-label="Ampliar odontograma 3D">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M8 3H5a2 2 0 0 0-2 2v3"></path>
                    <path d="M16 3h3a2 2 0 0 1 2 2v3"></path>
                    <path d="M21 16v3a2 2 0 0 1-2 2h-3"></path>
                    <path d="M3 16v3a2 2 0 0 0 2 2h3"></path>
                </svg>
                Ampliar
            </button>
        </div> -->
        @canany(['admisiones.crear', 'admisiones.gestionar'])
        <a href="{{ route('admisiones.create') }}" class="btn btn-primary admisiones-primary-action">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            Nueva admisión
        </a>
        @endcanany
    </div>
</section>

<div class="modal-backdrop" id="modalOdontograma3D" aria-hidden="true">
    <section class="modal modal-lg admision-odontograma-modal" role="dialog" aria-modal="true"
        aria-labelledby="modalOdontograma3DTitulo">
        <div class="modal-header">
            <div>
                <h3 id="modalOdontograma3DTitulo">Odontograma 3D</h3>
                <p class="admision-odontograma-help">Arrastra el modelo para girarlo y usa la rueda para acercar.</p>
            </div>
            <button type="button" class="modal-close" id="cerrar-odontograma-3d" aria-label="Cerrar odontograma 3D">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </div>
        <div class="modal-body admision-odontograma-modal-body">
            <div class="admision-odontograma-modal-stage" id="odontograma-3d-modal-stage"></div>
        </div>
    </section>
</div>

<section class="card admisiones-table-card">
    <div class="card-header admisiones-card-header">
        <div>
            <h2>Registros de admisión</h2>
        </div>
        <div class="card-header-actions">
            <span class="tabla-status" id="crud-status">
                <span class="dot"></span>
                <span id="crud-status-text">Cargando...</span>
            </span>
        </div>
    </div>

    <div class="admisiones-filters" aria-label="Filtros de admisiones">
        <div class="admisiones-filter-heading">
            <div>
                <strong>Filtrar registros</strong>
                <span>Selecciona los criterios que también se aplicarán al PDF.</span>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" id="btnLimpiarFiltros">
                Limpiar filtros
            </button>
        </div>

        <div class="admisiones-filter-grid">
            <div class="form-group admisiones-search-field">
                <label for="filtro-buscar">Buscar paciente</label>
                <span class="admisiones-input-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="7" />
                        <path d="m20 20-4-4" />
                    </svg>
                </span>
                <input type="search" id="filtro-buscar" name="buscar" value="{{ request('buscar') }}" class="form-control"
                    placeholder="Nombre, CI o motivo de consulta"
                    autocomplete="off">
            </div>

            <div class="form-group">
                <label for="filtro-clinica">Clínica destino</label>
                <select id="filtro-clinica" name="clinica_id" class="form-control">
                    <option value="">Todas las clínicas</option>
                    @foreach ($clinicasFiltro as $clinica)
                        <option value="{{ $clinica->id }}" @selected((string) request('clinica_id') === (string) $clinica->id)>{{ $clinica->especialidad }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="filtro-docente">Docente</label>
                <select id="filtro-docente" name="docente_id" class="form-control">
                    <option value="">Todos los docentes</option>
                    @foreach ($docentesFiltro as $docente)
                        <option value="{{ $docente->id }}" @selected((string) request('docente_id') === (string) $docente->id)>{{ $docente->nombre_completo }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="filtro-estudiante">Estudiante</label>
                <select id="filtro-estudiante" name="estudiante_id" class="form-control">
                    <option value="">Todos los estudiantes</option>
                    @foreach ($estudiantesFiltro as $estudiante)
                        <option value="{{ $estudiante->id }}" @selected((string) request('estudiante_id') === (string) $estudiante->id)>{{ $estudiante->nombre_completo }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="filtro-estado">Estado de remisión</label>
                <select id="filtro-estado" name="estado" class="form-control">
                    <option value="">Todos los estados</option>
                    <option value="pendiente" @selected(request('estado') === 'pendiente')>Pendiente</option>
                    <option value="asignada" @selected(request('estado') === 'asignada')>Asignada</option>
                </select>
            </div>

            <div class="form-group">
                <label for="filtro-desde">Desde</label>
                <input type="date" id="filtro-desde" name="desde" value="{{ request('desde') }}" class="form-control">
            </div>

            <div class="form-group">
                <label for="filtro-hasta">Hasta</label>
                <input type="date" id="filtro-hasta" name="hasta" value="{{ request('hasta') }}" class="form-control">
            </div>
        </div>
    </div>

    <div class="table-wrap admisiones-table-wrap">
        <table class="admisiones-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Paciente</th>
                    <th>Motivo</th>
                    <th>Remisión</th>
                    <th>Docente</th>
                    <th>Estudiante</th>
                    <th>Estado</th>
                    <th>Atención</th>
                    <th>Registrado por</th>
                    <th>Fecha</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody id="tbodyAdmisiones">
                @include('admisiones.partials.filas')
            </tbody>
        </table>
    </div>

    <div class="admisiones-pagination" id="paginacionWrap">{{ $registros->links() }}</div>
</section>
</div>

@include('pacientes-remitidos.partials.modal-asignacion')

@endsection

@push('scripts')
@if(\App\Support\RecursosFrontend::threeLocal())
    <x-three-importmap />
    <script type="module" src="{{ asset('js/odontograma-3d.js') }}"></script>
@elseif(\App\Support\RecursosFrontend::compilado('public/js/odontograma-3d.js'))
    @vite('public/js/odontograma-3d.js')
@endif
@endpush

@push('scripts')
<script>
    (() => {
        'use strict';

        const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

        const URLS = {
            tabla: @json(route('admisiones.tabla')),
            store: @json(route('admisiones.store')),
            datos: (id) => `/admisiones/${id}/datos`,
            update: (id) => `/admisiones/${id}`,
            destroy: (id) => `/admisiones/${id}`,
        };

        const $tbody = document.getElementById('tbodyAdmisiones');
        const $pagWrap = document.getElementById('paginacionWrap');
        const $status = document.getElementById('crud-status');
        const $statusText = document.getElementById('crud-status-text');
        const $totalLabel = document.getElementById('crud-total-label');

        const $filtroBuscar = document.getElementById('filtro-buscar');
        const $filtroClinica = document.getElementById('filtro-clinica');
        const $filtroDocente = document.getElementById('filtro-docente');
        const $filtroEstudiante = document.getElementById('filtro-estudiante');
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

        async function cargarTabla(page = 1) {
            if (cargando) return;
            cargando = true;

            setStatus('loading', 'Cargando...');
            $tbody?.classList.add('loading');

            const params = new URLSearchParams();
            if ($filtroBuscar?.value.trim()) params.set('buscar', $filtroBuscar.value.trim());
            if ($filtroClinica?.value) params.set('clinica_id', $filtroClinica.value);
            if ($filtroDocente?.value) params.set('docente_id', $filtroDocente.value);
            if ($filtroEstudiante?.value) params.set('estudiante_id', $filtroEstudiante.value);
            if ($filtroEstado?.value) params.set('estado', $filtroEstado.value);
            if ($filtroDesde?.value) params.set('desde', $filtroDesde.value);
            if ($filtroHasta?.value) params.set('hasta', $filtroHasta.value);
            if (page > 1) params.set('page', page);

            try {
                const res = await fetch(`${URLS.tabla}?${params}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    credentials: 'same-origin',
                });

                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const data = await res.json();

                $tbody.innerHTML = data.filas || '';
                $pagWrap.innerHTML = data.paginacion || '';
                $totalLabel.textContent = `${data.total} admisiones registradas`;

                setStatus('idle');
            } catch (err) {
                console.error('[Admisiones] Error:', err);
                $tbody.innerHTML = `
                <tr><td colspan="11">
                    <div class="empty-state"><p>Error al cargar admisiones.</p></div>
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
        [$filtroClinica, $filtroDocente, $filtroEstudiante, $filtroEstado].forEach((control) => {
            control?.addEventListener('change', () => cargarTabla(1));
        });
        $filtroDesde?.addEventListener('change', () => cargarTabla(1));
        $filtroHasta?.addEventListener('change', () => cargarTabla(1));

        $btnLimpiar?.addEventListener('click', () => {
            $filtroBuscar.value = '';
            $filtroClinica.value = '';
            $filtroDocente.value = '';
            $filtroEstudiante.value = '';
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


            const actionBtn = e.target.closest('[data-action]');
            if (!actionBtn) return;

            const action = actionBtn.dataset.action;
            const id = actionBtn.dataset.id;
            const nombre = actionBtn.dataset.nombre || 'esta admisión';

            switch (action) {
                case 'eliminar':
                    eliminar(id, nombre);
                    break;
            }
        });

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

                toast('success', data.message || 'Admisión eliminada.');
                cargarTabla(1);
            } catch (err) {
                console.error('[Admisiones] Error:', err);
                toast('error', err.message || 'No se pudo eliminar.');
                setStatus('idle');
            }
        }

        window.addEventListener('admision:guardada', () => {
            cargarTabla(1);
        });

        window.addEventListener('remision:asignada', () => {
            cargarTabla(1);
        });

        window.AdmisionesLista = {
            cargar: cargarTabla,
            toast: toast
        };

    })();
</script>
@endpush
