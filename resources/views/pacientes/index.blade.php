@extends('layouts.app')

@section('title', 'Gestión de Pacientes')
@section('page-title', 'Pacientes')
@section('page-subtitle', 'Directorio de atención clínica')

@section('content')

@if($errors->any())
<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif

<div class="patients-page">
    <section class="patients-welcome" aria-labelledby="patients-welcome-title">
        <div class="patients-welcome__copy">
            <span class="patients-eyebrow">DIRECTORIO CLÍNICO</span>
            <h2 id="patients-welcome-title">Una atención más cercana empieza aquí</h2>
            <p>Encuentra a cada paciente y continúa su cuidado desde un solo lugar.</p>
            <div class="patients-welcome__count">
                <span class="patients-welcome__count-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                        <circle cx="10" cy="7" r="4" />
                        <path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                    </svg>
                </span>
                <span><strong id="crud-total-label">{{ $registros->total() }} pacientes registrados</strong><small>Directorio actualizado</small></span>
            </div>
        </div>
        <div class="patients-welcome__actions">
            <x-boton-reporte ruta="pacientes.reporte" />
            @can('pacientes.crear')
            <button type="button" class="btn btn-primary patients-new-button" id="btnNuevoPaciente">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="12" y1="5" x2="12" y2="19" />
                    <line x1="5" y1="12" x2="19" y2="12" />
                </svg>
                Registrar paciente
            </button>
            @endcan
        </div>
        <svg class="patients-welcome__decoration" viewBox="0 0 220 220" fill="none" aria-hidden="true">
            <circle cx="110" cy="110" r="88" stroke="currentColor" stroke-width="1" />
            <circle cx="110" cy="110" r="64" stroke="currentColor" stroke-width="1" />
            <path d="M110 52c-22 0-38 16-38 39 0 22 13 40 20 57 4 9 6 22 13 22s7-20 12-20 8 20 14 20 10-13 14-23c7-16 19-34 19-56 0-23-16-39-38-39-7 0-13 5-16 5s-8-5-20-5Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round" />
            <path d="M93 109c3 4 8 6 17 6s14-2 17-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
        </svg>
    </section>

    <section class="patients-directory card" aria-labelledby="patients-directory-title">
        <div class="patients-directory__heading">
            <div>
                <span class="patients-section-label">CUIDADO Y SEGUIMIENTO</span>
                <h2 id="patients-directory-title">Directorio de pacientes</h2>
                <p>Consulta datos básicos y accede rápidamente a la atención.</p>
            </div>
            <span class="patients-live-status" id="crud-status" role="status" aria-live="polite">
                <span class="dot"></span>
                <span id="crud-status-text">Cargando...</span>
            </span>
        </div>

        <div class="patients-filters">
            <div class="patients-search">
                <label class="sr-only" for="filtro-buscar">Buscar paciente por nombre o CI</label>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" />
                    <path d="m20 20-4-4" />
                </svg>
                <input type="search" id="filtro-buscar" class="form-control"
                    placeholder="Buscar por nombre o CI..."
                    autocomplete="off">
            </div>
            <label class="sr-only" for="filtro-genero">Filtrar por género</label>
            <select id="filtro-genero" class="form-control patients-gender-filter">
                <option value="">Todos los géneros</option>
                @foreach ($generos as $g)
                <option value="{{ $g }}">{{ $g }}</option>
                @endforeach
            </select>
            <label class="sr-only" for="filtro-desde">Registrado desde</label>
            <input type="date" id="filtro-desde" class="form-control patients-date-filter"
                value="{{ request('desde') }}" title="Registrado desde">
            <label class="sr-only" for="filtro-hasta">Registrado hasta</label>
            <input type="date" id="filtro-hasta" class="form-control patients-date-filter"
                value="{{ request('hasta') }}" title="Registrado hasta">
            <button type="button" class="btn btn-secondary patients-clear-button" id="btnLimpiarFiltros">
                Limpiar filtros
            </button>
        </div>

        <div class="patients-results">
            <div class="patients-results__heading">
                <span>Personas en seguimiento</span>
                <span class="patients-results__hint">Selecciona una acción para continuar</span>
            </div>
            <div class="patients-table-wrap">
                <table class="patients-table">
                    <thead class="sr-only">
                        <tr>
                            <th>Paciente</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyPacientes">
                        @include('pacientes.partials.filas')
                    </tbody>
                </table>
            </div>
            <div class="patients-pagination" id="paginacionWrap">{{ $registros->links() }}</div>
        </div>
    </section>
</div>

@include('pacientes.partials.modal')
@canany(['admisiones.crear', 'admisiones.gestionar'])
@include('pacientes.partials.modal-radiologia')
@endcanany

@endsection

@push('scripts')
<script>
    (() => {
        'use strict';

        const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

        const URLS = {
            tabla: @json(route('pacientes.tabla')),
            store: @json(route('pacientes.store')),
            datos: (id) => `/pacientes/${id}/datos`,
            update: (id) => `/pacientes/${id}`,
            destroy: (id) => `/pacientes/${id}`,
        };

        const $tbody = document.getElementById('tbodyPacientes');
        const $pagWrap = document.getElementById('paginacionWrap');
        const $status = document.getElementById('crud-status');
        const $statusText = document.getElementById('crud-status-text');
        const $totalLabel = document.getElementById('crud-total-label');

        const $filtroBuscar = document.getElementById('filtro-buscar');
        const $filtroGenero = document.getElementById('filtro-genero');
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
            if ($filtroGenero?.value) params.set('genero', $filtroGenero.value);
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
                $totalLabel.textContent = `${data.total} pacientes registrados`;

                setStatus('idle');
            } catch (err) {
                console.error('[Pacientes] Error:', err);
                $tbody.innerHTML = `
                <tr><td colspan="7">
                    <div class="empty-state"><p>Error al cargar pacientes.</p></div>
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
        $filtroGenero?.addEventListener('change', () => cargarTabla(1));
        $filtroDesde?.addEventListener('change', () => cargarTabla(1));
        $filtroHasta?.addEventListener('change', () => cargarTabla(1));

        $btnLimpiar?.addEventListener('click', () => {
            $filtroBuscar.value = '';
            $filtroGenero.value = '';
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

            if (e.target.closest('#btnNuevoPaciente')) {
                PacienteModal.abrirCrear();
                return;
            }

            const actionBtn = e.target.closest('[data-action]');
            if (!actionBtn) return;

            const action = actionBtn.dataset.action;
            const id = actionBtn.dataset.id;
            const nombre = actionBtn.dataset.nombre || 'este paciente';

            switch (action) {
                case 'solicitar-radiologia':
                    window.PacienteRadiologiaModal?.abrir(id, nombre);
                    break;
                case 'editar':
                    abrirEdicion(id);
                    break;
                case 'eliminar':
                    eliminar(id, nombre);
                    break;
            }
        });

        async function abrirEdicion(id) {
            setStatus('loading', 'Cargando datos...');

            try {
                const res = await fetch(URLS.datos(id), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    credentials: 'same-origin',
                });

                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const data = await res.json();
                PacienteModal.abrirEdicion(data);
                setStatus('idle');
            } catch (err) {
                console.error('[Pacientes] Error:', err);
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

                toast('success', data.message || 'Paciente eliminado.');
                cargarTabla(1);
            } catch (err) {
                console.error('[Pacientes] Error:', err);
                toast('error', err.message || 'No se pudo eliminar.');
                setStatus('idle');
            }
        }

        window.addEventListener('paciente:guardado', () => {
            cargarTabla(1);
        });

        window.PacientesLista = {
            cargar: cargarTabla,
            toast: toast
        };

    })();
</script>
@endpush
