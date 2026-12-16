<div class="seguimiento-summary">
    <div class="seguimiento-summary__item"><span class="seguimiento-summary__label">Ficha</span><span class="seguimiento-summary__value">#{{ $registro->admision_id }}</span></div>
    <div class="seguimiento-summary__item"><span class="seguimiento-summary__label">Cl&iacute;nica</span><span class="seguimiento-summary__value">{{ $registro->clinica?->especialidad }}</span></div>
    <div class="seguimiento-summary__item"><span class="seguimiento-summary__label">Tratamientos</span><span class="seguimiento-summary__value">{{ $registro->tratamientosRealizados->count() }}</span></div>
    <div class="seguimiento-summary__item"><span class="seguimiento-summary__label">Historia</span><span class="seguimiento-summary__value">{{ $cerrada ? 'Cerrada' : 'Activa' }}</span></div>
</div>

@php($avancesDisponiblesParaTratamiento = $avancesDisponiblesParaTratamiento ?? collect())

@if($cerrada)
    <div class="alert alert-warning">La historia est&aacute; cerrada. Los tratamientos permanecen disponibles &uacute;nicamente para consulta.</div>
@endif

@include('historias.partials.seguimiento.atajos', ['seccionActual' => 'tratamientos'])

@include('tratamientos-realizados.partials.avances', [
    'registro' => $registro,
    'historiaAtencion' => $registro,
    'cerrada' => $cerrada,
    'esEstudiante' => $esEstudiante,
    'puedeAutorizarAvances' => $puedeAutorizarAvances,
    'scopeKey' => 'seguimiento-'.$registro->id,
])

@if($esEstudiante && ! $cerrada && $avancesDisponiblesParaTratamiento->isEmpty())
    <div class="alert alert-info">
        @if($registro->tieneAvanceAutorizado())
            Cada avance autorizado ya est&aacute; asociado a un tratamiento. Registre y espere la aprobaci&oacute;n de un nuevo avance antes de proponer otro tratamiento.
        @else
            Primero registre un avance de la historia y espere su aprobaci&oacute;n docente. Necesita un avance autorizado y disponible para cada tratamiento.
        @endif
    </div>
@endif

@if($puedeCrearTratamiento)
    @canany(['atenciones.crear', 'atenciones.gestionar'])
        <details class="seguimiento-compose">
            <summary>+ Proponer un nuevo tratamiento</summary>
            <form action="{{ route('tratamientos-realizados.store') }}" method="POST" class="form-grid" data-seguimiento-form>
                @csrf
                <input type="hidden" name="historia_clinica_id" value="{{ $registro->id }}">
                <div class="form-group">
                    <label for="seguimiento-avance-tratamiento-nuevo">Avance autorizado</label>
                    <select id="seguimiento-avance-tratamiento-nuevo" name="sesion_atencion_id" class="form-control" required>
                        <option value="">Seleccione el avance que respalda este tratamiento</option>
                        @foreach($avancesDisponiblesParaTratamiento as $avance)
                            <option value="{{ $avance->id }}">Avance #{{ $avance->id }} &middot; {{ $avance->fecha?->format('d/m/Y') }} &middot; {{ IlluminateSupportStr::limit($avance->diagnostico, 70) }}</option>
                        @endforeach
                    </select>
                    <small class="form-hint">Este avance no podr&aacute; volver a utilizarse en otro tratamiento.</small>
                </div>
                <div class="form-group">
                    <label for="seguimiento-tratamiento-nuevo">Tratamiento</label>
                    <select id="seguimiento-tratamiento-nuevo" name="tratamiento_id" class="form-control" required>
                        <option value="">Seleccione un tratamiento de esta especialidad</option>
                        @foreach($catalogo as $opcion)
                            <option value="{{ $opcion->id }}">{{ $opcion->nombre }} &middot; Bs {{ number_format((float) $opcion->costo, 2) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="seguimiento-pieza-nueva">Pieza dental</label>
                    <input id="seguimiento-pieza-nueva" name="pieza_dental" class="form-control" maxlength="20">
                </div>
                <div class="form-group">
                    <label for="seguimiento-observacion-nueva">Observaci&oacute;n</label>
                    <textarea id="seguimiento-observacion-nueva" name="observacion" class="form-control" maxlength="2000"></textarea>
                </div>
                <div><button type="submit" class="btn btn-primary">Enviar propuesta al docente</button></div>
            </form>
        </details>
    @endcanany
@endif

<div class="table-wrap seguimiento-table-wrap">
    <table class="seguimiento-table">
        <thead>
            <tr>
                <th>Tratamiento</th>
                <th>Pieza</th>
                <th>Costo</th>
                <th>Estado</th>
                <th>Autorizaci&oacute;n</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse($registro->tratamientosRealizados as $tratamiento)
                @php
                    $estadoClase = match ($tratamiento->estado) {
                        'culminado', 'realizado', 'completado' => 'badge-success',
                        'rechazado', 'cancelado' => 'badge-danger',
                        'pendiente', 'propuesta', 'finalizado' => 'badge-warning',
                        default => 'badge-info',
                    };
                @endphp
                <tr>
                    <td>
                        <span class="seguimiento-table__primary">#{{ $tratamiento->id }} &middot; {{ $tratamiento->tratamiento?->nombre }}</span>
                        @if($tratamiento->observacion)<span class="seguimiento-table__secondary">{{ $tratamiento->observacion }}</span>@endif
                    </td>
                    <td>{{ $tratamiento->pieza_dental ?: 'Sin especificar' }}</td>
                    <td class="table-value">Bs {{ number_format((float) $tratamiento->costo_cobrado, 2) }}</td>
                    <td><span class="badge {{ $estadoClase }}">{{ ucfirst(str_replace('_', ' ', $tratamiento->estado)) }}</span></td>
                    <td>
                        @if($tratamiento->estaAutorizado())
                            <span class="seguimiento-table__primary">{{ $tratamiento->autorizador?->nombre_completo }}</span>
                            <span class="seguimiento-table__secondary">{{ $tratamiento->fecha_autorizacion?->format('d/m/Y H:i') }}</span>
                        @else
                            <span class="badge badge-warning">Pendiente</span>
                        @endif
                    </td>
                    <td>
                        <div class="seguimiento-actions">
                            @if($puedeAutorizarTratamientos && in_array($tratamiento->estado, ['pendiente', 'propuesta'], true) && ! $tratamiento->estaAutorizado())
                                <form action="{{ route('tratamientos-realizados.autorizar', $tratamiento->id) }}" method="POST" data-seguimiento-form>
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-primary">Autororizar tratamiento</button>
                                </form>
                            @endif

                            @if($esEstudiante && ! $cerrada && in_array($tratamiento->estado, ['pendiente', 'propuesta', 'rechazado'], true))
                                @canany(['atenciones.editar', 'atenciones.gestionar'])
                                    <form action="{{ route('tratamientos-realizados.destroy', $tratamiento->id) }}" method="POST" data-seguimiento-form data-confirm="&iquest;Eliminar definitivamente esta propuesta? Esta acci&oacute;n no se puede deshacer.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                                    </form>
                                @endcanany
                            @endif

                            @if($esEstudiante && ! $cerrada && $tratamiento->estado === 'en_proceso')
                                @canany(['atenciones.editar', 'atenciones.gestionar'])
                                    <form action="{{ route('tratamientos-realizados.finalizar', $tratamiento->id) }}" method="POST" data-seguimiento-form data-confirm="&iquest;Confirmas que deseas finalizar este tratamiento?">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-secondary">Finalizar</button>
                                    </form>
                                @endcanany
                            @endif

                            @if($puedeAutorizarTratamientos && $tratamiento->estado === 'finalizado')
                                <form action="{{ route('tratamientos-realizados.culminar', $tratamiento->id) }}" method="POST" data-seguimiento-form data-confirm="&iquest;Confirmas la culminaci&oacute;n cl&iacute;nica del tratamiento?">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-primary">Confirmar culminaci&oacute;n</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
                <tr class="seguimiento-detail-row">
                    <td colspan="6">
                        <details class="seguimiento-details">
                            <summary>Ver opciones del tratamiento</summary>
                            <div class="seguimiento-details__body">
                                @if($puedeAutorizarTratamientos && in_array($tratamiento->estado, ['pendiente', 'propuesta'], true) && ! $tratamiento->estaAutorizado())
                                    <div class="seguimiento-form-panel">
                                        <h4>Rechazar propuesta</h4>
                                        <form action="{{ route('tratamientos-realizados.rechazar', $tratamiento->id) }}" method="POST" class="form-grid" data-seguimiento-form>
                                            @csrf
                                            <div class="form-group">
                                                <label for="seguimiento-rechazo-{{ $tratamiento->id }}">Motivo del rechazo</label>
                                                <input id="seguimiento-rechazo-{{ $tratamiento->id }}" name="motivo" class="form-control" minlength="5" maxlength="2000" required>
                                            </div>
                                            <div><button type="submit" class="btn btn-sm btn-danger">Rechazar propuesta</button></div>
                                        </form>
                                    </div>
                                @endif

                                @if($esEstudiante && ! $cerrada && in_array($tratamiento->estado, ['pendiente', 'propuesta', 'rechazado'], true))
                                    @canany(['atenciones.editar', 'atenciones.gestionar'])
                                        <div class="seguimiento-form-panel">
                                            <h4>{{ $tratamiento->estado === 'rechazado' ? 'Corregir y reenviar propuesta' : 'Editar propuesta' }}</h4>
                                            <form action="{{ route('tratamientos-realizados.update', $tratamiento->id) }}" method="POST" class="form-grid" data-seguimiento-form>
                                                @csrf
                                                @method('PUT')
                                                <div class="form-group">
                                                    <label for="seguimiento-tratamiento-{{ $tratamiento->id }}">Tratamiento</label>
                                                    <select id="seguimiento-tratamiento-{{ $tratamiento->id }}" name="tratamiento_id" class="form-control" required>
                                                        @foreach($catalogo as $opcion)
                                                            <option value="{{ $opcion->id }}" @selected((int) $tratamiento->tratamiento_id === (int) $opcion->id)>{{ $opcion->nombre }} &middot; Bs {{ number_format((float) $opcion->costo, 2) }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="form-group">
                                                    <label for="seguimiento-pieza-{{ $tratamiento->id }}">Pieza dental</label>
                                                    <input id="seguimiento-pieza-{{ $tratamiento->id }}" name="pieza_dental" value="{{ $tratamiento->pieza_dental }}" class="form-control" maxlength="20">
                                                </div>
                                                <div class="form-group">
                                                    <label for="seguimiento-observacion-{{ $tratamiento->id }}">Observaci&oacute;n</label>
                                                    <textarea id="seguimiento-observacion-{{ $tratamiento->id }}" name="observacion" class="form-control" maxlength="2000">{{ $tratamiento->observacion }}</textarea>
                                                </div>
                                                <div><button type="submit" class="btn btn-primary">Guardar y enviar al docente</button></div>
                                            </form>
                                        </div>
                                    @endcanany
                                @endif

                            </div>
                        </details>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="seguimiento-empty-cell">Esta historia todav&iacute;a no tiene tratamientos propuestos.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
