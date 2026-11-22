@extends('layouts.app')

@section('title', $esPortalEstudiante ? 'Mis Historias Clínicas' : ($esDocente ? 'Historias de mis estudiantes' : 'Historias Clínicas'))

@php
    $esPortalEstudiante = auth()->user()->hasAnyRole(['estudiante', 'interno']);
    $puedeAdministrarHistorias = !$esPortalEstudiante
        && auth()->user()->canAny(['historias.editar', 'historias.eliminar']);
@endphp

@section('content')
<div class="student-patients-page">
    <section class="student-patients-hero">
        <div class="student-patients-hero__main">
            <span class="student-patients-hero__icon" aria-hidden="true"><x-icono nombre="historia" /></span>
            <div>
                <span class="student-patients-hero__eyebrow">{{ $esPortalEstudiante ? 'Portal estudiantil' : 'Gestión clínica' }}</span>
                <h1>{{ $esPortalEstudiante ? 'Mis Historias Clínicas' : ($esDocente ? 'Historias de mis estudiantes' : 'Historias Clínicas') }}</h1>
                <p>
                    @if($esPortalEstudiante)
                        Consulta tus historias asignadas y gestiona la atención clínica de cada paciente.
                    @elseif($esDocente)
                        Revisa y acompaña las historias clínicas de los estudiantes que tienes asignados.
                    @else
                        Consulta cada expediente y accede a las herramientas de seguimiento habilitadas para tu rol.
                    @endif
                </p>
            </div>
        </div>
        <div class="student-patients-hero__aside">
            <div class="student-patients-total" aria-label="Total de historias clínicas">
                <strong id="crud-total-label">{{ $registros->total() }}</strong>
                <span>{{ $esPortalEstudiante ? 'historias asignadas' : ($esDocente ? 'historias supervisadas' : 'historias registradas') }}</span>
            </div>
            @if($esPortalEstudiante)
                <a class="btn btn-secondary" href="{{ route('estudiante.derivados') }}">
                    <x-icono nombre="asignar" /> Pacientes derivados
                </a>
            @else
                <x-boton-reporte ruta="historias.reporte" />
                @can('historias.crear')
                    <button type="button" class="btn btn-primary" id="btnNuevaHistoria">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19" />
                            <line x1="5" y1="12" x2="19" y2="12" />
                        </svg>
                        Nueva Historia
                    </button>
                @endcan
            @endif
        </div>
    </section>

    <div class="student-patient-filters student-patient-filters--management" @if($esPortalEstudiante) data-estudiante-filtros @endif>
        <div class="form-group">
            <label for="filtro-buscar">Buscar</label>
            <div class="student-patient-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="8" />
                    <path d="m21 21-4.35-4.35" />
                </svg>
                <input type="text" id="filtro-buscar" class="form-control"
                    value="{{ request('buscar') }}" placeholder="Paciente, CI o archivo..." autocomplete="off">
            </div>
        </div>

        <div class="form-group">
            <label for="filtro-clinica">Clínica</label>
            <select id="filtro-clinica" class="form-control">
                <option value="">Todas las clínicas</option>
                @foreach ($clinicas as $c)
                    <option value="{{ $c->id }}" @selected(request('clinica_id') == $c->id)>{{ $c->especialidad }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="filtro-desde">Abierta desde</label>
            <input type="date" id="filtro-desde" value="{{ request('desde') }}" class="form-control">
        </div>

        <div class="form-group">
            <label for="filtro-hasta">Abierta hasta</label>
            <input type="date" id="filtro-hasta" value="{{ request('hasta') }}" class="form-control">
        </div>

        <div class="form-group student-patient-filters__actions">
            <label>&nbsp;</label>
            <button type="button" class="btn btn-secondary" id="btnLimpiarFiltros">Limpiar</button>
        </div>
    </div>

    <div class="student-patient-filter-status">
        <span class="tabla-status" id="crud-status">
            <span class="dot"></span>
            <span id="crud-status-text">Cargando...</span>
        </span>
    </div>

    <div data-estudiante-tabla>
        @fragment('tabla-estudiante')
        <div class="student-patient-table{{ $puedeAdministrarHistorias ? ' student-patient-table--management' : '' }}">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Paciente y ficha</th>
                            <th>{{ $esPortalEstudiante ? 'Atención clínica' : 'Asignación clínica' }}</th>
                            <th>Estado y actividad</th>
                            <th>Seguimiento</th>
                            @if($puedeAdministrarHistorias)
                                <th>Administración</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody id="tbodyHistorias">
                        @include('historias.partials.filas')
                    </tbody>
                </table>
            </div>
        </div>

        <div class="student-patient-pagination" id="paginacionWrap">{{ $registros->links() }}</div>
        @endfragment
    </div>
</div>

{{-- Modales --}}
@unless($esPortalEstudiante)
    @include('historias.partials.modal')
@endunless
@if($esDocente)
    @include('historias.partials.modal-aprobar-plan-clinico')
@endif
@include('historias.partials.modal-seguimiento')

@if(auth()->user()->hasAnyRole(['estudiante', 'interno']))
    @canany(['solicitudes-insumos.crear', 'solicitudes-insumos.gestionar', 'insumos.gestionar'])
        @include('solicitudes-insumos.partials.modal-designado')
    @endcanany
@endif
@endsection

@push('scripts')
<script>
    (() => {
        'use strict';

        const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

        const URLS = {
            tabla: @json(route('historias.tabla')),
            store: @json(route('historias.store')),
            datos: (id) => `/historias/${id}/datos`,
            update: (id) => `/historias/${id}`,
            destroy: (id) => `/historias/${id}`,
        };

        const $tbody = document.getElementById('tbodyHistorias');
        const $pagWrap = document.getElementById('paginacionWrap');
        const $status = document.getElementById('crud-status');
        const $statusText = document.getElementById('crud-status-text');
        const $totalLabel = document.getElementById('crud-total-label');
        const columnasTabla = @json($puedeAdministrarHistorias ? 5 : 4);

        const $filtroBuscar = document.getElementById('filtro-buscar');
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

                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const data = await res.json();

                $tbody.innerHTML = data.filas || '';
                $pagWrap.innerHTML = data.paginacion || '';
                $totalLabel.textContent = data.total;

                setStatus('idle');
            } catch (err) {
                console.error('[Historias] Error:', err);
                $tbody.innerHTML = `
                <tr><td colspan="${columnasTabla}">
                    <div class="empty-state"><p>Error al cargar historias.</p></div>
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
        $filtroDesde?.addEventListener('change', () => cargarTabla(1));
        $filtroHasta?.addEventListener('change', () => cargarTabla(1));

        $btnLimpiar?.addEventListener('click', () => {
            $filtroBuscar.value = '';
            $filtroClinica.value = '';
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

            if (e.target.closest('#btnNuevaHistoria')) {
                HistoriaModal.abrirCrear();
                return;
            }

            const actionBtn = e.target.closest('[data-action]');
            if (!actionBtn) return;

            const action = actionBtn.dataset.action;
            const id = actionBtn.dataset.id;
            const nombre = actionBtn.dataset.nombre || 'esta historia';

            switch (action) {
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
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin',
                });

                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const data = await res.json();
                HistoriaModal.abrirEdicion(data);
                setStatus('idle');
            } catch (err) {
                console.error('[Historias] Error:', err);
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

                toast('success', data.message || 'Historia eliminada.');
                cargarTabla(1);
            } catch (err) {
                console.error('[Historias] Error:', err);
                toast('error', err.message || 'No se pudo eliminar.');
                setStatus('idle');
            }
        }

        window.addEventListener('historia:guardada', () => {
            cargarTabla(1);
        });

        window.HistoriasLista = {
            cargar: cargarTabla,
            toast: toast
        };

    })();
</script>
@endpush
