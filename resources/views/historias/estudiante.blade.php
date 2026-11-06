@extends('layouts.app')

@section('title', $titulo)

@section('content')
<div class="student-patients-page">

    {{-- ============================================
         HERO
         ============================================ --}}
    <section class="student-patients-hero">
        <div class="student-patients-hero__main">
            <span class="student-patients-hero__icon" aria-hidden="true">
                <x-icono nombre="historia" />
            </span>
            <div>
                <span class="student-patients-hero__eyebrow">Portal estudiantil</span>
                <h1>{{ $titulo }}</h1>
                <p>Consulta la ficha del paciente y gestiona su atención clínica desde un solo lugar.</p>
            </div>
        </div>

        <div class="student-patients-hero__aside">
            <div class="student-patients-total" aria-label="Total de historias clínicas">
                <strong data-estudiante-total>{{ $registros->total() }}</strong>
                <span>historias clínicas</span>
            </div>
            <a class="btn btn-secondary" href="{{ route('estudiante.derivados') }}">
                <x-icono nombre="asignar" /> Pacientes derivados
            </a>
        </div>
    </section>

    {{-- ============================================
         FILTROS
         ============================================ --}}
    @include('historias.partials.filtros-estudiante')

    {{-- ============================================
         TABLA
         ============================================ --}}
    <div data-estudiante-tabla>
        @fragment('tabla-estudiante')
        <div class="student-patient-table student-patient-table--student-histories">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Paciente y ficha</th>
                            <th scope="col">Atención clínica</th>
                            <th scope="col">Estado y fechas</th>
                            <th scope="col">Actividad</th>
                            <th scope="col">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($registros as $historia)
                            <tr>
                                {{-- PACIENTE --}}
                                <td data-label="Paciente y ficha">
                                    <div class="student-table-patient">
                                        <span class="student-table-patient__icon" aria-hidden="true">
                                            <x-icono nombre="ficha" />
                                        </span>
                                        <div>
                                            <strong>{{ $historia->paciente?->nombre_completo ?? 'Paciente sin nombre' }}</strong>
                                            <span>Ficha #{{ $historia->admision_id }} · Historia #{{ $historia->id }}</span>
                                            <small>
                                                CI: {{ $historia->paciente?->ci ?: 'Sin registro' }}
                                                · {{ $historia->paciente?->edad !== null ? $historia->paciente->edad.' años' : 'Edad no registrada' }}
                                            </small>
                                        </div>
                                    </div>
                                </td>

                                {{-- ATENCIÓN CLÍNICA --}}
                                <td data-label="Atención clínica">
                                    <div class="student-table-stack">
                                        <strong>{{ $historia->clinica?->especialidad ?: 'Sin especialidad' }}</strong>
                                        <span><strong>Docente:</strong> {{ $historia->docente?->nombre_completo ?? 'Sin docente' }}</span>
                                        <span><strong>Consulta:</strong> {{ $historia->admision?->motivo_consulta ?: 'Sin motivo registrado' }}</span>
                                    </div>
                                </td>

                                {{-- ESTADO Y FECHAS --}}
                                <td data-label="Estado y fechas">
                                    <div class="student-table-stack">
                                        <span class="badge {{ $historia->autorizado ? 'is-success' : 'is-warning' }}">
                                            {{ $historia->autorizado ? ucfirst($historia->estado) : 'Pendiente de revisión docente' }}
                                        </span>
                                        <span>
                                            <strong>Inicio:</strong>
                                            {{ ($historia->fecha_inicio ?? $historia->remision?->fecha_asignacion ?? $historia->created_at)?->format('d/m/Y') ?? '—' }}
                                        </span>
                                        <span>
                                            <strong>Culminación:</strong>
                                            {{ $historia->fecha_fin?->format('d/m/Y') ?? 'En curso' }}
                                        </span>
                                    </div>
                                </td>

                                {{-- ACTIVIDAD --}}
                                <td data-label="Actividad">
                                    <div class="student-table-activity">
                                        <span><x-icono nombre="archivos" /> {{ $historia->archivos_count }} archivos</span>
                                        <span><x-icono nombre="tratamientos" /> {{ $historia->tratamientos_realizados_count }} tratamientos</span>
                                    </div>
                                </td>

                                {{-- ACCIONES --}}
                                <td data-label="Acciones">
                                    <div class="student-table-main-actions">
                                        <a class="btn btn-sm btn-primary" href="{{ route('estudiante.historia', $historia->id) }}">
                                            <x-icono nombre="historia" /> Abrir historia
                                        </a>
                                        <a class="btn btn-sm btn-secondary" href="{{ route('admisiones.show', $historia->admision_id) }}">
                                            <x-icono nombre="ficha" /> Ver ficha
                                        </a>
                                    </div>

                                    <details class="student-table-more">
                                        <summary>Gestión clínica</summary>
                                        <div class="student-table-more__actions">

                                            <button type="button" class="btn btn-sm btn-secondary estudiante-modal-action"
                                                data-historia-seguimiento="{{ $historia->id }}"
                                                data-seguimiento-seccion="tratamientos"
                                                data-seguimiento-titulo="Tratamientos"
                                                aria-haspopup="dialog">
                                                <x-icono nombre="tratamientos" /> Gestionar tratamientos
                                            </button>

                                            <button type="button" class="btn btn-sm btn-secondary estudiante-modal-action"
                                                data-historia-seguimiento="{{ $historia->id }}"
                                                data-seguimiento-seccion="archivos"
                                                data-seguimiento-titulo="Archivos adjuntos"
                                                aria-haspopup="dialog">
                                                <x-icono nombre="archivos" /> Gestionar archivos
                                            </button>

                                            {{-- Control de esterilización (deshabilitado)
                                            @canany(['esterilizaciones.ver', 'esterilizaciones.gestionar'])
                                                <button type="button" class="btn btn-sm btn-secondary estudiante-modal-action"
                                                    data-historia-seguimiento="{{ $historia->id }}"
                                                    data-seguimiento-seccion="controles"
                                                    data-seguimiento-titulo="Controles de esterilización"
                                                    aria-haspopup="dialog">
                                                    <x-icono nombre="control" /> Ver control
                                                </button>
                                            @endcanany
                                            --}}

                                            <button type="button" class="btn btn-sm btn-secondary estudiante-modal-action"
                                                data-historia-seguimiento="{{ $historia->id }}"
                                                data-seguimiento-seccion="recibos"
                                                data-seguimiento-titulo="Recibos de Caja"
                                                aria-haspopup="dialog">
                                                <x-icono nombre="recibo" /> Ver pagos
                                            </button>

                                            @canany(['solicitudes-insumos.ver', 'solicitudes-insumos.gestionar', 'insumos.gestionar'])
                                                <button type="button" class="btn btn-sm btn-secondary estudiante-modal-action"
                                                    data-historia-seguimiento="{{ $historia->id }}"
                                                    data-seguimiento-seccion="solicitudes"
                                                    data-seguimiento-titulo="Solicitudes de insumos"
                                                    aria-haspopup="dialog">
                                                    <x-icono nombre="insumos" /> Solicitar insumos
                                                </button>
                                            @endcanany

                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="empty-state">
                                        <p>No hay pacientes que coincidan con los filtros. Los pacientes asignados por tu docente aparecerán aquí.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="student-patient-pagination">
            {{ $registros->links() }}
        </div>
        @endfragment
    </div>

</div>

{{-- ============================================
     MODALES
     ============================================ --}}
@include('historias.partials.modal-seguimiento')

@canany(['solicitudes-insumos.crear', 'solicitudes-insumos.gestionar', 'insumos.gestionar'])
    @include('solicitudes-insumos.partials.modal-designado')
@endcanany
@endsection