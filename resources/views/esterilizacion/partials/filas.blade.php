@forelse ($items as $est)
<tr data-id="{{ $est->id }}">
    <td><code>{{ $est->id }}</code></td>

    <td>
        <strong>{{ $est->historiaClinica?->paciente?->nombre_completo ?? 'Sin paciente' }}</strong><br>
        <small>Historia #{{ $est->historia_clinica_id ?? '—' }}</small>
    </td>

    <td>
        <span class="badge badge-info">
            {{ $est->clinica?->especialidad ?? '—' }}
        </span>
    </td>

    <td>
        <strong>{{ $est->estudiante?->nombre_completo ?? '—' }}</strong><br>
        <small>CI: {{ $est->estudiante?->ci ?? 'Sin registrar' }}</small>
    </td>

    <td>
        <small>Solicitados: <strong>{{ $est->cantidad_sobres }}</strong></small><br>
        <small>Recibidos: <strong>{{ $est->sobres_recibidos ?? 'Pendiente' }}</strong></small>
    </td>

    <td>
        <small>
            @if ($est->fecha_entrega)
            {{ $est->fecha_entrega->format('d/m/Y') }}
            @else
            —
            @endif
            @if ($est->fecha_recojo)
            → {{ $est->fecha_recojo->format('d/m/Y') }}
            @endif
        </small>
    </td>

    <td>
        <span class="badge badge-info">{{ $est->estado_proceso }}</span>
        @if ($est->habilitada)
        <span class="badge badge-success">Habilitada</span>
        @else
        <span class="badge badge-danger">Deshabilitada</span>
        @endif
    </td>

    <td>
        <div class="actions"><a class="btn btn-sm btn-secondary" href="{{ route('esterilizacion.control', $est->id) }}"><x-icono nombre="control" />
                @can('esterilizaciones.gestionar')
                    @if(!$est->fecha_entrega)
                        Aceptar y recibir
                    @elseif(!$est->estaListaParaRecojo())
                        Marcar listo
                    @else
                        Ver seguimiento
                    @endif
                @else
                    {{ $est->estaListaParaRecojo() && !$est->fecha_recojo ? 'Confirmar recojo' : 'Ver seguimiento' }}
                @endcan
            </a>
            @if(!$est->fecha_entrega && !$est->fecha_preparacion && !$est->fecha_recojo)
            @if($est->historia_clinica_id)
                @canany(['esterilizaciones.editar', 'esterilizaciones.gestionar'])
                <button type="button" class="btn btn-sm btn-secondary"
                    data-action="editar" data-id="{{ $est->id }}">
                    <x-icono nombre="editar" /> Editar
                </button>
                @endcanany
            @endif

            @canany(['esterilizaciones.eliminar', 'esterilizaciones.gestionar'])
            <button type="button" class="btn btn-sm btn-danger"
                data-action="eliminar"
                data-id="{{ $est->id }}"
                data-nombre="Esterilización #{{ $est->id }}">
                <x-icono nombre="eliminar" /> Eliminar
            </button>
            @endcanany
            @endif
        </div>
    </td>
</tr>
@empty
<tr>
    <td colspan="8">
        <div class="empty-state">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 2v6M15 2v6M6 8h12v10a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V8z" />
                <path d="M9 14h6" />
            </svg>
            <p>No hay registros de esterilización</p>
        </div>
    </td>
</tr>
@endforelse
