@php
    $colores = [
        'pendiente' => 'warning',
        'autorizado' => 'info',
        'aprobado' => 'success',
        'parcial' => 'info',
        'entregado' => 'success',
        'rechazado' => 'danger',
        'cancelado' => 'muted',
    ];
    $etiquetas = [
        'pendiente' => 'Pendiente de docente',
        'autorizado' => 'Pendiente de Insumos',
        'aprobado' => 'Aprobada por Insumos',
        'parcial' => 'Entrega parcial',
        'entregado' => 'Entregada',
        'rechazado' => 'Rechazada',
        'cancelado' => 'Cancelada',
    ];
    $siguientesPasos = [
        'pendiente' => 'Revisión del docente',
        'autorizado' => 'Revisión del área de Insumos',
        'aprobado' => 'Lista para entregar',
        'parcial' => 'Faltan insumos por entregar',
        'entregado' => 'Proceso completado',
        'rechazado' => 'Requiere corrección',
        'cancelado' => 'Proceso finalizado',
    ];
@endphp
@forelse ($items as $sol)
@php
    $color = $colores[$sol->estado] ?? 'muted';
    $historia = $sol->historiaClinica ?? $sol->tratamientoRealizado?->historiaClinica;
@endphp
<tr data-id="{{ $sol->id }}" class="solicitud-list-row">
    <td>
        <div class="solicitud-list-id"><code>#{{ $sol->id }}</code></div>
        <div class="solicitud-list-meta">{{ $sol->created_at?->format('d/m/Y') }}</div>
        <small class="solicitud-list-meta">{{ $sol->created_at?->format('H:i') }}</small>
    </td>
    <td>
        <div class="solicitud-list-main">
            <strong>{{ $sol->estudiante?->nombre_completo ?? '—' }}</strong>
            <small>{{ $historia?->paciente?->nombre_completo ?? 'Sin paciente vinculado' }}</small>
            @if($historia?->admision_id)
                <small>Ficha #{{ $historia->admision_id }}</small>
            @endif
        </div>
    </td>
    <td>
        <div class="solicitud-list-attention">
            <span class="badge badge-info">{{ $sol->clinica?->especialidad ?? '—' }}</span>
            <strong>{{ $sol->tratamiento?->nombre ?? $sol->tratamientoRealizado?->tratamiento?->nombre ?? 'Sin tratamiento' }}</strong>
            <small class="solicitud-list-meta">{{ $sol->pieza ? 'Pieza '.$sol->pieza : 'Sin pieza específica' }}</small>
        </div>
    </td>
    <td>
        <div class="solicitud-list-main">
            <strong>{{ $sol->detalles_count ?? 0 }} {{ ($sol->detalles_count ?? 0) === 1 ? 'insumo' : 'insumos' }}</strong>
            @if($sol->detalles->isNotEmpty())
                <small>{{ $sol->detalles->first()->insumo?->nombre ?? 'Insumo' }}</small>
                @if($sol->detalles->count() > 1)
                    <small>+ {{ $sol->detalles->count() - 1 }} adicional(es)</small>
                @endif
            @endif
        </div>
    </td>
    <td>
        <div class="solicitud-list-status">
            <span class="badge badge-{{ $color }}">{{ $etiquetas[$sol->estado] ?? ucfirst($sol->estado) }}</span>
            <small>{{ $siguientesPasos[$sol->estado] ?? 'En seguimiento' }}</small>
        </div>
    </td>
    <td>
        <div class="solicitud-list-main">
            <strong>{{ $sol->docente?->nombre_completo ?? 'Docente pendiente' }}</strong>
            <small>Docente</small>
            @if($sol->encargado)
                <strong>{{ $sol->encargado->nombre_completo }}</strong>
                <small>Área de Insumos</small>
            @endif
        </div>
    </td>
    <td class="solicitud-list-actions">
        <div class="actions">
            <button type="button" class="btn btn-sm btn-secondary" data-action="ver" data-id="{{ $sol->id }}">
                <x-icono nombre="ficha" /> Ver
            </button>

            @if (in_array($sol->estado, ['pendiente', 'rechazado'], true))
                @if((int) $sol->usuario_id === auth()->id() || auth()->user()->hasAnyRole(['admin', 'subadmin']))
                    @canany(['solicitudes-insumos.editar', 'solicitudes-insumos.gestionar', 'insumos.gestionar'])
                        <button type="button" class="btn btn-sm btn-secondary" data-action="editar" data-id="{{ $sol->id }}">
                            <x-icono nombre="editar" /> Editar
                        </button>
                    @endcanany
                @endif
            @endif

            @if ($sol->estado === 'pendiente')
                @can('solicitudes-insumos.autorizar')
                    <button type="button" class="btn btn-sm btn-primary" data-action="autorizar" data-id="{{ $sol->id }}">
                        <x-icono nombre="autorizar" /> Autorizar
                    </button>
                    <button type="button" class="btn btn-sm btn-danger" data-action="rechazar" data-id="{{ $sol->id }}">
                        <x-icono nombre="rechazar" /> Rechazar
                    </button>
                @endcan
            @endif

            @if ($sol->estado === 'autorizado' && auth()->user()->hasAnyRole(['insumos', 'admin', 'subadmin']))
                @canany(['solicitudes-insumos.aprobar', 'solicitudes-insumos.gestionar', 'insumos.gestionar'])
                    <button type="button" class="btn btn-sm btn-primary" data-action="aprobar" data-id="{{ $sol->id }}">
                        <x-icono nombre="autorizar" /> Aprobar
                    </button>
                @endcanany
            @endif

            @if(in_array($sol->estado, ['autorizado', 'aprobado'], true) && auth()->user()->hasAnyRole(['insumos', 'admin', 'subadmin']))
                @canany(['solicitudes-insumos.rechazar', 'solicitudes-insumos.gestionar', 'insumos.gestionar'])
                    <button type="button" class="btn btn-sm btn-danger" data-action="rechazar" data-id="{{ $sol->id }}">
                        <x-icono nombre="rechazar" /> Rechazar
                    </button>
                @endcanany
            @endif

            @if (in_array($sol->estado, ['aprobado','parcial'], true) || ($sol->estado === 'autorizado' && $sol->sesion_atencion_id))
                @can('solicitudes-insumos.entregar')
                    <button type="button" class="btn btn-sm btn-primary" data-action="entregar" data-id="{{ $sol->id }}">
                        <x-icono nombre="entregar" /> Entregar
                    </button>
                @endcan
            @endif

            @if (in_array($sol->estado, ['pendiente', 'rechazado'], true))
                @can('solicitudes-insumos.eliminar')
                    <button type="button" class="btn btn-sm btn-danger" data-action="eliminar" data-id="{{ $sol->id }}">
                        <x-icono nombre="eliminar" /> Eliminar
                    </button>
                @endcan
            @endif
        </div>
    </td>
</tr>
@empty
<tr>
    <td colspan="7">
        <div class="empty-state">
            <p>No hay solicitudes</p>
        </div>
    </td>
</tr>
@endforelse
