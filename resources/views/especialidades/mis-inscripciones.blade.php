@extends('layouts.app')

@section('title', 'Mis inscripciones')
@section('page-title', 'Mis inscripciones')
@section('page-subtitle', 'Registro de especialidades asignadas')

@section('content')
<div class="dashboard-toolbar">
    <div class="toolbar-info">
        <span class="toolbar-dot live"></span>
        <span>{{ $inscripciones->count() }} registro(s)</span>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Especialidades</h2>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nombre Completo</th>
                    <th>Especialidad</th>
                    <th>Fecha de Inscripción</th>
                    <th>Fecha de Baja</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($inscripciones as $index => $registro)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $registro['nombre_completo'] }}</td>
                        <td>{{ $registro['especialidad'] }}</td>
                        <td>{{ $registro['fecha_inscripcion'] }}</td>
                        <td>{{ $registro['fecha_baja'] }}</td>
                        <td>
                            <span class="badge {{ $registro['habilitada'] ? 'badge-success' : 'badge-danger' }}">
                                {{ $registro['habilitada'] ? 'Activa' : 'Inactiva' }}
                            </span>
                        </td>
                        <td>
                            @if ($registro['habilitada'])
                                <form method="POST" action="{{ route('especialidades.mis-inscripciones.destroy', $registro['id']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="btn btn-sm btn-danger"
                                        onclick="return confirm('¿Deseas darte de baja de esta especialidad? Tus registros anteriores se conservarán.')"
                                    >
                                        Darme de baja
                                    </button>
                                </form>
                            @else
                                <span class="text-muted">Sin acciones</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <p>No tiene inscripciones registradas.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
