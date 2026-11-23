@php
    $cerrada = $cerrada ?? false;
    $esEstudiante = $esEstudiante ?? \App\Services\AccesoClinico::esEstudiante(auth()->user());
    $puedeAutorizarAvances = $puedeAutorizarAvances ?? (! $cerrada
        && ! $esEstudiante
        && auth()->user()->canAny(['historias.autorizar', 'historias.gestionar']));
    $historiaAtencion = $historiaAtencion ?? $registro->historiaClinica;
    $modoSolicitudInsumos = $modoSolicitudInsumos ?? null;
    $pago = $registro->resumenPago();
    $sesiones = $registro->sesionesAtencion->sortByDesc('fecha')->sortByDesc('id');
    $pendientes = $sesiones->where('autorizado', false)->count();
    $puedeRegistrarAvance = $esEstudiante
        && ! $cerrada
        && $pago['estado'] === 'pagado'
        && in_array($registro->estado, ['autorizado', 'en_proceso'], true);
    $puedeRevisarAvance = $puedeAutorizarAvances && $pago['estado'] === 'pagado';
@endphp

<section class="attention-progress" aria-labelledby="attention-progress-title-{{ $registro->id }}">
    <header class="attention-progress__header">
        <div>
            <span class="attention-progress__eyebrow">Seguimiento cl&iacute;nico</span>
            <h3 id="attention-progress-title-{{ $registro->id }}">Avances del tratamiento #{{ $registro->id }}</h3>
            @if($registro->observacion)
                <p>{{ $registro->observacion }}</p>
            @endif
        </div>
        <div class="attention-progress__counts" aria-label="Resumen de avances">
            <span><strong>{{ $sesiones->count() }}</strong> registrados</span>
            <span class="{{ $pendientes > 0 ? 'is-pending' : 'is-complete' }}"><strong>{{ $pendientes }}</strong> por revisar</span>
        </div>
    </header>

    <div class="attention-progress__steps">
        <div class="attention-progress__step {{ $registro->estaAutorizado() ? 'is-complete' : 'is-pending' }}">
            <span>1</span>
            <div><strong>Autorizaci&oacute;n</strong><small>{{ $registro->estaAutorizado() ? 'Aprobado por el docente' : 'Pendiente del docente' }}</small></div>
        </div>
        <div class="attention-progress__step {{ $pago['estado'] === 'pagado' ? 'is-complete' : 'is-pending' }}">
            <span>2</span>
            <div><strong>Pago en Caja</strong><small>{{ $pago['estado'] === 'pagado' ? 'Pago completo' : 'Saldo Bs '.number_format($pago['saldo'], 2) }}</small></div>
        </div>
        <div class="attention-progress__step {{ $sesiones->isNotEmpty() ? 'is-complete' : 'is-pending' }}">
            <span>3</span>
            <div><strong>Atenci&oacute;n</strong><small>{{ $sesiones->isNotEmpty() ? $sesiones->count().' avance(s)' : 'Sin avances registrados' }}</small></div>
        </div>
        <div class="attention-progress__step {{ $pendientes === 0 && $sesiones->isNotEmpty() ? 'is-complete' : 'is-pending' }}">
            <span>4</span>
            <div><strong>Revisi&oacute;n</strong><small>{{ $pendientes > 0 ? $pendientes.' pendiente(s)' : ($sesiones->isEmpty() ? 'A&uacute;n no aplica' : 'Al d&iacute;a') }}</small></div>
        </div>
    </div>

    @if($esEstudiante && in_array($registro->estado, ['pendiente', 'propuesta'], true))
        <div class="alert alert-warning">El docente debe autorizar el tratamiento antes de enviarlo a Caja y registrar avances.</div>
    @elseif($esEstudiante && $registro->estado === 'rechazado')
        <div class="alert alert-danger">La propuesta fue rechazada. Corr&iacute;gela y vuelve a enviarla al docente.</div>
    @elseif($esEstudiante && in_array($registro->estado, ['autorizado', 'en_proceso'], true) && $pago['estado'] !== 'pagado')
        <div class="attention-payment-notice">
            <div>
                <strong>{{ $pago['estado'] === 'parcial' ? 'Pago parcial registrado' : 'Pago pendiente en Caja' }}</strong>
                <span>Para registrar un avance, el tratamiento debe estar pagado completamente.</span>
            </div>
            <dl>
                <div><dt>Costo</dt><dd>Bs {{ number_format($pago['costo'], 2) }}</dd></div>
                <div><dt>Pagado</dt><dd>Bs {{ number_format($pago['pagado'], 2) }}</dd></div>
                <div><dt>Saldo</dt><dd>Bs {{ number_format($pago['saldo'], 2) }}</dd></div>
            </dl>
        </div>
    @elseif($puedeAutorizarAvances && $pendientes > 0 && $pago['estado'] !== 'pagado')
        <div class="alert alert-warning">El avance no puede autorizarse porque el tratamiento no registra un pago completo en Caja.</div>
    @elseif($puedeRevisarAvance && $pendientes > 0)
        <div class="alert alert-info">Hay {{ $pendientes }} avance(s) pendiente(s). Revise la descripci&oacute;n y deje una observaci&oacute;n antes de autorizar si corresponde.</div>
    @endif

    @if($puedeRegistrarAvance)
        @canany(['historias.editar', 'historias.gestionar'])
            <div class="attention-progress__composer">
                <div class="attention-progress__composer-copy">
                    <span class="attention-progress__eyebrow">Nueva atenci&oacute;n</span>
                    <h4>Registrar avance realizado</h4>
                    <p>Registra el diagn&oacute;stico y la acci&oacute;n cl&iacute;nica realizada. Quedar&aacute; pendiente de revisi&oacute;n docente.</p>
                </div>
                <form action="{{ route('sesiones-atencion.store', $registro->id) }}" method="POST" class="form-grid" data-form-atencion data-estudiante-form data-seguimiento-form>
                    @csrf
                    <div class="form-group">
                        <label for="avance-fecha-{{ $registro->id }}">Fecha de atenci&oacute;n</label>
                        <input id="avance-fecha-{{ $registro->id }}" name="fecha" type="date" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="avance-diagnostico-{{ $registro->id }}">Diagn&oacute;stico</label>
                        <textarea id="avance-diagnostico-{{ $registro->id }}" name="diagnostico" class="form-control" rows="3" required maxlength="5000" placeholder="Registre el diagn&oacute;stico cl&iacute;nico de la atenci&oacute;n."></textarea>
                    </div>
                    <div class="form-group">
                        <label for="avance-accion-clinica-{{ $registro->id }}">Acci&oacute;n cl&iacute;nica</label>
                        <textarea id="avance-accion-clinica-{{ $registro->id }}" name="accion_clinica" class="form-control" rows="3" required maxlength="5000" placeholder="Describa el procedimiento o acci&oacute;n realizada."></textarea>
                    </div>
                    <div><button type="submit" class="btn btn-primary"><x-icono nombre="avance" /> Registrar avance</button></div>
                    <p data-form-error role="alert"></p>
                </form>
            </div>
        @endcanany
    @endif

    <div class="attention-progress__timeline">
        @forelse($sesiones as $sesion)
            <article class="attention-progress__entry {{ $sesion->autorizado ? 'is-approved' : 'is-pending' }}">
                <div class="attention-progress__marker" aria-hidden="true"></div>
                <div class="attention-progress__entry-body">
                    <header>
                        <div>
                            <strong>Avance #{{ $sesion->id }}</strong>
                            <time datetime="{{ $sesion->fecha?->toDateString() }}">{{ $sesion->fecha?->format('d/m/Y') }}</time>
                        </div>
                        <span class="badge {{ $sesion->autorizado ? 'badge-success' : 'badge-warning' }}">
                            {{ $sesion->autorizado ? 'Autorizado' : 'Pendiente de revisi&oacute;n' }}
                        </span>
                    </header>

                    <dl class="attention-progress__clinical-data">
                        <div>
                            <dt>Diagn&oacute;stico</dt>
                            <dd>{{ $sesion->diagnostico ?: 'No registrado' }}</dd>
                        </div>
                        <div>
                            <dt>Acci&oacute;n cl&iacute;nica</dt>
                            <dd>{{ $sesion->accion_clinica ?: $sesion->descripcion }}</dd>
                        </div>
                    </dl>

                    @unless($esEstudiante)
                        <p class="attention-progress__meta">
                            Estudiante: {{ $sesion->estudiante?->nombre_completo ?? $historiaAtencion?->estudiante?->nombre_completo ?? 'Sin asignar' }}
                            <span aria-hidden="true">&middot;</span>
                            Docente: {{ $sesion->docente?->nombre_completo ?? $historiaAtencion?->docente?->nombre_completo ?? 'Sin asignar' }}
                        </p>
                    @endunless

                    @if($sesion->observacion_docente)
                        <div class="attention-progress__observation"><strong>Observaci&oacute;n docente</strong><p>{{ $sesion->observacion_docente }}</p></div>
                    @endif

                    @if($sesion->autorizador)
                        <p class="attention-progress__meta">Revisado por {{ $sesion->autorizador->nombre_completo }} el {{ $sesion->fecha_autorizacion?->format('d/m/Y H:i') }}.</p>
                    @endif

                    @if(! $sesion->autorizado && $puedeRevisarAvance)
                        <form action="{{ route('sesiones-atencion.autorizar', $sesion->id) }}" method="POST" class="attention-progress__review" data-form-atencion data-estudiante-form data-seguimiento-form>
                            @csrf
                            <div class="form-group">
                                <label for="avance-observacion-{{ $sesion->id }}">Observaci&oacute;n docente <span class="text-muted">(opcional)</span></label>
                                <textarea id="avance-observacion-{{ $sesion->id }}" name="observacion_docente" class="form-control" rows="2" maxlength="2000" placeholder="Registre una indicación clínica si es necesario."></textarea>
                            </div>
                            <button type="submit" class="btn btn-sm btn-primary"><x-icono nombre="autorizar" /> Autorizar avance</button>
                        </form>
                    @endif

                    @if($esEstudiante && ! $cerrada && $sesion->autorizado && in_array($registro->estado, ['autorizado', 'en_proceso'], true))
                        @canany(['solicitudes-insumos.crear', 'solicitudes-insumos.gestionar', 'insumos.gestionar'])
                            @if($modoSolicitudInsumos === 'designado')
                                <button type="button" class="btn btn-sm btn-secondary" data-solicitar-designado data-historia="{{ $historiaAtencion?->id }}" data-tratamiento="{{ $registro->tratamiento_id }}">Solicitar insumos</button>
                            @elseif($modoSolicitudInsumos === 'sesion')
                                <button type="button" class="btn btn-sm btn-secondary"
                                    data-solicitar-insumos
                                    data-clinica="{{ $registro->clinica_id }}"
                                    data-tratamiento="{{ $registro->id }}"
                                    data-sesion="{{ $sesion->id }}"
                                    data-nombre="{{ $registro->tratamiento?->nombre }}"
                                    data-pieza="{{ $registro->pieza_dental }}">
                                    Solicitar insumos
                                </button>
                            @endif
                        @endcanany
                    @endif
                </div>
            </article>
        @empty
            <div class="attention-progress__empty">
                <x-icono nombre="avance" />
                <div><strong>Sin avances registrados</strong><p>El historial de atenciones aparecer&aacute; aqu&iacute;.</p></div>
            </div>
        @endforelse
    </div>
</section>
