@extends('layouts.app')

@section('title', 'Mis pacientes derivados')

@section('content')
<div class="student-patients-page">
    <section class="student-patients-hero student-patients-hero--referrals">
        <div class="student-patients-hero__main">
            <span class="student-patients-hero__icon" aria-hidden="true"><x-icono nombre="asignar" /></span>
            <div>
                <span class="student-patients-hero__eyebrow">Portal estudiantil</span>
                <h1>Mis pacientes derivados</h1>
                <p>Revisa los pacientes asignados, consulta su ficha de admisión y continúa su atención clínica.</p>
            </div>
        </div>
        <div class="student-patients-hero__aside">
            <div class="student-patients-total" aria-label="Total de derivaciones recibidas">
                <strong data-estudiante-total>{{ $registros->total() }}</strong>
                <span>derivaciones recibidas</span>
            </div>
            <a class="btn btn-secondary" href="{{ route('estudiante.historias') }}">
                <x-icono nombre="historia" /> Mis historias clínicas
            </a>
        </div>
    </section>

    @include('historias.partials.filtros-estudiante')

    <div data-estudiante-tabla>
        @fragment('tabla-estudiante')
        <div class="student-patient-table">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Paciente y ficha</th>
                            <th>Atención clínica</th>
                            <th>Asignación</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($registros as $remision)
                            @php($historiasDelEstudiante = $remision->historiasClinicas->where('estudiante_id', auth()->id()))
                            <tr>
                                <td>
                                    <div class="student-table-patient">
                                        <span class="student-table-patient__icon student-table-patient__icon--referral" aria-hidden="true"><x-icono nombre="asignar" /></span>
                                        <div>
                                            <strong>{{ $remision->paciente?->nombre_completo ?? 'Paciente sin nombre' }}</strong>
                                            <span>Ficha #{{ $remision->admision_id }} · Derivación #{{ $remision->id }}</span>
                                            <small>CI: {{ $remision->paciente?->ci ?: 'Sin registro' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="student-table-stack">
                                        <strong>{{ $remision->clinica?->especialidad ?: 'Sin especialidad' }}</strong>
                                        <span><b>Consulta:</b> {{ $remision->admision?->motivo_consulta ?: 'Sin motivo registrado' }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="student-table-stack">
                                        <strong>{{ $remision->docente?->nombre_completo ?? 'Sin docente' }}</strong>
                                        <span>{{ $remision->fecha_asignacion?->format('d/m/Y H:i') ?? 'Fecha no registrada' }}</span>
                                    </div>
                                </td>
                                <td><span class="badge badge-info">{{ ucfirst($remision->estado) }}</span></td>
                                <td>
                                    <div class="student-table-main-actions">
                                        <a class="btn btn-sm btn-secondary" href="{{ route('admisiones.show', ['admision' => $remision->admision_id, 'origen' => 'derivados']) }}">
                                            <x-icono nombre="ficha" /> Ver ficha
                                        </a>
                                        @forelse($historiasDelEstudiante as $historia)
                                            <a class="btn btn-sm btn-primary" href="{{ route('estudiante.historia', $historia->id) }}">
                                                <x-icono nombre="historia" /> Abrir historia #{{ $historia->id }}
                                            </a>
                                        @empty
                                            <span class="student-table-pending">Historia pendiente de creación</span>
                                        @endforelse
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="empty-state"><p>Todavía no tienes pacientes derivados.</p></div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="student-patient-pagination">{{ $registros->links() }}</div>
        @endfragment
    </div>
</div>
@endsection
