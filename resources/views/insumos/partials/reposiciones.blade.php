@php
    $etiquetas = [
        'pendiente' => 'Pendiente de Jefatura',
        'autorizado' => 'Pendiente de Dirección',
        'aprobado' => 'Pendiente de recepción',
        'parcial' => 'Recepción parcial',
        'recibido' => 'Recibida',
        'rechazado' => 'Rechazada',
    ];
    $clasesEstado = [
        'pendiente' => 'warning',
        'autorizado' => 'info',
        'aprobado' => 'info',
        'parcial' => 'warning',
        'recibido' => 'success',
        'rechazado' => 'danger',
    ];
@endphp

@forelse($registros as $registro)
<tr data-reposicion="{{ $registro->id }}">
    <td>
        <div class="reposicion-solicitud">
            <strong>#{{ $registro->id }}</strong>
            <span>{{ $registro->estudiante?->nombre_completo }}</span>
            <small>{{ $registro->fecha_solicitud?->format('d/m/Y') }}</small>
            <p>{{ $registro->observaciones }}</p>
        </div>
    </td>
    <td>
        <div class="reposicion-detalles">
            @foreach($registro->detalles as $detalle)
                <div class="reposicion-detalle">
                    <strong>{{ $detalle->insumo?->nombre }}</strong>
                    <small>{{ $detalle->insumo?->clinica?->especialidad }}</small>
                    <span>Solicitado: {{ $detalle->cantidad_solicitada }} · Recibido: {{ $detalle->cantidad_entregada }} {{ $detalle->insumo?->cantidad }}</span>
                </div>
            @endforeach
        </div>
    </td>
    <td>
        <span class="badge badge-{{ $clasesEstado[$registro->estado] ?? 'info' }}">
            {{ $etiquetas[$registro->estado] ?? ucfirst($registro->estado) }}
        </span>
        @if($registro->motivo_rechazo)
            <p class="reposicion-motivo">{{ $registro->motivo_rechazo }}</p>
        @endif
    </td>
    <td>
        <div class="reposicion-aprobaciones">
            <span><strong>Jefatura:</strong> {{ $registro->aprobadorJefatura?->nombre_completo ?? 'Pendiente' }}</span>
            @if($registro->fecha_aprobacion_jefatura)
                <small>{{ $registro->fecha_aprobacion_jefatura->format('d/m/Y H:i') }}</small>
            @endif
            <span><strong>Dirección:</strong> {{ $registro->encargado?->nombre_completo ?? 'Pendiente' }}</span>
            @if($registro->fecha_aprobacion)
                <small>{{ $registro->fecha_aprobacion->format('d/m/Y H:i') }}</small>
            @endif
            @foreach($registro->entregas as $recepcion)
                <span><strong>Recepción:</strong> {{ $recepcion->usuario?->nombre_completo }}</span>
                <small>{{ $recepcion->fecha_entrega?->format('d/m/Y H:i') }} · {{ $recepcion->cantidad }}</small>
            @endforeach
        </div>
    </td>
    <td>
        <div class="reposicion-acciones">
            @if($registro->estado === 'pendiente' && auth()->user()->hasAnyRole(['jefatura-clinicas', 'admin']))
                <form action="{{ route('insumos.reposiciones-revisar', $registro->id) }}" method="POST" data-reposicion-form>
                    @csrf
                    <input type="hidden" name="accion" value="jefatura">
                    <button class="btn btn-primary btn-sm">Validar necesidad</button>
                </form>
            @endif

            @if($registro->estado === 'autorizado' && auth()->user()->hasAnyRole(['director', 'admin']) && (int) $registro->jefatura_aprobado_por !== auth()->id())
                <form action="{{ route('insumos.reposiciones-revisar', $registro->id) }}" method="POST" data-reposicion-form>
                    @csrf
                    <input type="hidden" name="accion" value="director">
                    <button class="btn btn-primary btn-sm">Aprobar abastecimiento</button>
                </form>
            @endif

            @if(in_array($registro->estado, ['pendiente', 'autorizado'], true) && auth()->user()->hasAnyRole(['jefatura-clinicas', 'director', 'admin']))
                <details class="reposicion-accion-desplegable">
                    <summary>Rechazar solicitud</summary>
                    <form action="{{ route('insumos.reposiciones-revisar', $registro->id) }}" method="POST" data-reposicion-form>
                        @csrf
                        <input type="hidden" name="accion" value="rechazar">
                        <label>Motivo del rechazo
                            <input name="motivo" class="form-control" minlength="5" maxlength="2000" required>
                        </label>
                        <button class="btn btn-danger btn-sm">Registrar rechazo</button>
                    </form>
                </details>
            @endif

            @if(in_array($registro->estado, ['aprobado', 'parcial'], true) && auth()->user()->hasAnyRole(['insumos', 'director', 'admin']))
                <details class="reposicion-accion-desplegable">
                    <summary>Registrar recepción</summary>
                    <form action="{{ route('insumos.reposiciones-revisar', $registro->id) }}" method="POST" data-reposicion-form>
                        @csrf
                        <input type="hidden" name="accion" value="recibir">
                        @foreach($registro->detalles as $detalle)
                            <input type="hidden" name="detalles[{{ $loop->index }}][detalle_id]" value="{{ $detalle->id }}">
                            <label>{{ $detalle->insumo?->nombre }}
                                <input name="detalles[{{ $loop->index }}][cantidad_entregada]" class="form-control"
                                    type="number" min="0" max="{{ $detalle->pendiente }}" step="0.01"
                                    value="{{ $detalle->pendiente }}" required>
                            </label>
                        @endforeach
                        <button class="btn btn-primary btn-sm">Confirmar material recibido</button>
                    </form>
                </details>
            @endif

            @unless(
                ($registro->estado === 'pendiente' && auth()->user()->hasAnyRole(['jefatura-clinicas', 'admin']))
                || ($registro->estado === 'autorizado' && auth()->user()->hasAnyRole(['director', 'admin']))
                || (in_array($registro->estado, ['pendiente', 'autorizado'], true) && auth()->user()->hasAnyRole(['jefatura-clinicas', 'director', 'admin']))
                || (in_array($registro->estado, ['aprobado', 'parcial'], true) && auth()->user()->hasAnyRole(['insumos', 'director', 'admin']))
            )
                <span class="reposicion-sin-accion">Sin acciones pendientes</span>
            @endunless
        </div>
    </td>
</tr>
@empty
<tr><td colspan="5"><div class="empty-state">No hay solicitudes de reposición para este filtro.</div></td></tr>
@endforelse
