@forelse($registros as $registro)
    @php
        $tono = match ($registro->estado) {
            'pendiente', 'propuesta', 'finalizado' => 'warning',
            'culminado', 'realizado', 'completado' => 'success',
            'rechazado', 'cancelado' => 'danger',
            default => 'info',
        };
        $pago = $registro->resumenPago();
        $historiaAtencion = $registro->historiaClinica;
        $avances = $historiaAtencion?->sesionesAtencion ?? collect();
        $avancesPendientes = $avances->filter(fn ($sesion) => ! $sesion->autorizado || ! $sesion->autorizado_por || ! $sesion->fecha_autorizacion)->count();
    @endphp
    <tr data-id="{{ $registro->id }}">
        <td>{{ $registros->firstItem() + $loop->index }}</td>
        <td>
            <strong>{{ $registro->historiaClinica?->paciente?->nombre_completo ?? 'Sin paciente' }}</strong>
            <br><small class="text-muted">CI: {{ $registro->historiaClinica?->paciente?->ci ?? '—' }}</small>
        </td>
        <td>
            @if($esEstudiante)
                <span class="attention-cell-label">Docente responsable</span>
                <strong>{{ $registro->historiaClinica?->docente?->nombre_completo ?? 'Sin docente asignado' }}</strong>
            @else
                <span class="attention-cell-label">Estudiante</span>
                <strong>{{ $registro->historiaClinica?->estudiante?->nombre_completo ?? 'Sin estudiante asignado' }}</strong>
                <br><small class="text-muted">Docente: {{ $registro->historiaClinica?->docente?->nombre_completo ?? 'Sin docente asignado' }}</small>
            @endif
        </td>
        <td>
            <strong>{{ $registro->tratamiento?->nombre ?? 'Sin tratamiento' }}</strong>
            <br><small class="text-muted">{{ $registro->clinica?->especialidad ?? '—' }}</small>
        </td>
        <td>{{ $registro->pieza_dental ?: 'Sin especificar' }}</td>
        <td>
            <strong class="table-value">{{ number_format((float) $registro->costo_cobrado, 2) }}</strong>
            <br><span class="badge {{ $pago['estado'] === 'pagado' ? 'badge-success' : ($pago['estado'] === 'parcial' ? 'badge-warning' : 'badge-info') }}">
                {{ match ($pago['estado']) { 'pagado' => 'Pagado', 'parcial' => 'Pago parcial', default => 'Sin pago' } }}
            </span>
        </td>
        <td>
            <span class="badge badge-{{ $tono }}">{{ $estados[$registro->estado] ?? ucfirst(str_replace('_', ' ', $registro->estado)) }}</span>
            @if($registro->autorizador)
                <span class="attention-cell-note">Autorizado por {{ $registro->autorizador->nombre_completo }}</span>
            @endif
        </td>
        <td>
            <strong>{{ $avances->count() }}</strong>
            <br><small class="{{ $avancesPendientes > 0 ? 'attention-text-pending' : 'text-muted' }}">
                {{ $avancesPendientes > 0 ? $avancesPendientes.' por revisar' : 'Revisión al día' }}
            </small>
        </td>
        <td>
            <div class="actions attention-row-actions">
                <button type="button" class="btn btn-sm btn-secondary" data-avances-toggle="{{ $registro->id }}" aria-expanded="false" aria-controls="avances-{{ $registro->id }}">
                    <x-icono nombre="avance" /><span data-avances-label>Ver avances de la historia</span>
                </button>

                @canany(['historias.ver', 'historias.gestionar'])
                    <a class="btn btn-sm btn-secondary" href="{{ route('historias.show', $registro->historia_clinica_id) }}"><x-icono nombre="historia" /> Historia</a>
                @endcanany

                @if($puedeRevisar && in_array($registro->estado, ['pendiente', 'propuesta'], true))
                    <form action="{{ route('tratamientos-realizados.autorizar', $registro->id) }}" method="POST" data-form-atencion>
                        @csrf
                        <button class="btn btn-sm btn-primary"><x-icono nombre="autorizar" /> Autorizar para Caja</button>
                    </form>
                    <details class="attention-reject-action">
                        <summary class="btn btn-sm btn-danger"><x-icono nombre="rechazar" /> Observar</summary>
                        <form action="{{ route('tratamientos-realizados.rechazar', $registro->id) }}" method="POST" data-form-atencion>
                            @csrf
                            <div class="form-group">
                                <label for="motivo-rechazo-{{ $registro->id }}">Motivo de la observaci&oacute;n</label>
                                <textarea id="motivo-rechazo-{{ $registro->id }}" name="motivo" class="form-control" rows="2" minlength="5" maxlength="2000" required></textarea>
                            </div>
                            <button class="btn btn-sm btn-danger">Devolver al estudiante</button>
                        </form>
                    </details>
                @endif

                @if($esEstudiante && $registro->estado === 'en_proceso')
                    @canany(['atenciones.editar', 'atenciones.gestionar'])
                        <form action="{{ route('tratamientos-realizados.finalizar', $registro->id) }}" method="POST" data-form-atencion data-confirm="¿Confirmas que todos los avances ya fueron autorizados?">
                            @csrf
                            <button class="btn btn-sm btn-primary"><x-icono nombre="finalizar" /> Solicitar cierre</button>
                        </form>
                    @endcanany
                @endif

                @if($puedeRevisar && $registro->estado === 'finalizado')
                    <form action="{{ route('tratamientos-realizados.culminar', $registro->id) }}" method="POST" data-form-atencion>
                        @csrf
                        <button class="btn btn-sm btn-primary"><x-icono nombre="finalizar" /> Confirmar culminaci&oacute;n</button>
                    </form>
                @endif
            </div>
        </td>
    </tr>
    <tr class="realizado-detalle" id="avances-{{ $registro->id }}" hidden>
        <td colspan="9">
            @include('tratamientos-realizados.partials.avances', [
                'registro' => $registro,
                'historiaAtencion' => $historiaAtencion,
                'esEstudiante' => $esEstudiante,
                'puedeAutorizarAvances' => $puedeRevisar,
                'scopeKey' => 'realizado-'.$registro->id,
            ])
        </td>
    </tr>
@empty
    <tr><td colspan="9"><div class="empty-state"><p>No se encontraron tratamientos para los filtros seleccionados.</p></div></td></tr>
@endforelse
