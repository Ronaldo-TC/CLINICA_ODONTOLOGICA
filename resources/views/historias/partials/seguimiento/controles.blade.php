@php
    $esEstudiante = auth()->user()->hasAnyRole(['estudiante', 'interno']);
@endphp

<div class="seguimiento-summary">
    <div class="seguimiento-summary__item"><span class="seguimiento-summary__label">Historia</span><span class="seguimiento-summary__value">#{{ $registro->id }}</span></div>
    <div class="seguimiento-summary__item"><span class="seguimiento-summary__label">Cl&iacute;nica</span><span class="seguimiento-summary__value">{{ $registro->clinica?->especialidad }}</span></div>
    <div class="seguimiento-summary__item"><span class="seguimiento-summary__label">Controles</span><span class="seguimiento-summary__value">{{ $esterilizaciones->count() }}</span></div>
</div>

@if($esEstudiante && ! $cerrada)
    @canany(['esterilizaciones.crear', 'esterilizaciones.gestionar'])
        <details class="seguimiento-compose">
            <summary>+ Solicitar esterilizaci&oacute;n para este paciente</summary>
            <form action="{{ route('esterilizacion.store') }}" method="POST" class="form-grid" data-seguimiento-form>
                @csrf
                <input type="hidden" name="historia_clinica_id" value="{{ $registro->id }}">
                <input type="hidden" name="habilitada" value="1">
                <div class="form-group">
                    <label for="seguimiento-sobres-{{ $registro->id }}">Sobres</label>
                    <input id="seguimiento-sobres-{{ $registro->id }}" name="cantidad_sobres" type="number" min="1" max="1000" step="1" value="1" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="seguimiento-material-{{ $registro->id }}">Descripci&oacute;n del material</label>
                    <input id="seguimiento-material-{{ $registro->id }}" name="descripcion" maxlength="200" class="form-control">
                </div>
                <div><button type="submit" class="btn btn-primary">Enviar solicitud</button></div>
            </form>
        </details>
    @endcanany
@endif

@include('historias.partials.seguimiento.atajos', ['seccionActual' => 'controles'])

<div class="table-wrap seguimiento-table-wrap">
    <table class="seguimiento-table">
        <thead>
            <tr>
                <th>Control</th>
                <th>Material</th>
                <th>Correspondencia</th>
                <th>Estado</th>
                <th>Entrega</th>
                <th>Recojo</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse($esterilizaciones as $control)
                <tr>
                    <td><span class="seguimiento-table__primary">#{{ $control->id }}</span></td>
                    <td>
                        <span class="seguimiento-table__primary">{{ $control->sobres_recibidos ?? 'Pendiente' }} sobres &middot; {{ $control->paquetes_recibidos ?? 'Pendiente' }} paquetes</span>
                        <span class="seguimiento-table__secondary">{{ $control->descripcion ?: 'Sin descripcion' }}</span>
                    </td>
                    <td>De este paciente</td>
                    <td><span class="badge badge-info">{{ $control->estado_proceso }}</span></td>
                    <td>
                        <span class="seguimiento-table__primary">{{ $control->fecha_entrega?->format('d/m/Y') ?? 'Pendiente' }}</span>
                        @if($control->hora_entrega)<span class="seguimiento-table__secondary">{{ $control->hora_entrega }}</span>@endif
                    </td>
                    <td>
                        <span class="seguimiento-table__primary">{{ $control->fecha_recojo?->format('d/m/Y') ?? 'Pendiente' }}</span>
                        @if($control->hora_recojo)<span class="seguimiento-table__secondary">{{ $control->hora_recojo }}</span>@endif
                    </td>
                    <td>
                        <div class="seguimiento-actions">
                            <a class="btn btn-sm btn-secondary" href="{{ route('esterilizacion.control', $control->id) }}">Abrir control</a>
                            @if(! $control->fecha_entrega && ! $control->fecha_preparacion && ! $control->fecha_recojo)
                                @canany(['esterilizaciones.eliminar', 'esterilizaciones.gestionar'])
                                    <form action="{{ route('esterilizacion.destroy', $control->id) }}" method="POST" data-seguimiento-form data-confirm="&iquest;Eliminar este control de esterilizaci&oacute;n?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                                    </form>
                                @endcanany
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="seguimiento-empty-cell">No hay controles de esterilizaci&oacute;n visibles para esta historia.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
