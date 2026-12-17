@php
    $cerrada = $cerrada ?? false;
    $esEstudiante = $esEstudiante ?? \App\Services\AccesoClinico::esEstudiante(auth()->user());
    $historiaAtencion = $historiaAtencion ?? ($registro instanceof \App\Models\HistoriaClinica ? $registro : $registro->historiaClinica);
    $puedeAutorizarAvances = $puedeAutorizarAvances ?? (! $cerrada
        && ! $esEstudiante
        && auth()->user()->canAny(['historias.autorizar', 'historias.gestionar']));
    $tratamientoId = $tratamientoId ?? null;
    $esAvanceDeTratamiento = $tratamientoId !== null;
    $sesionesBase = $sesionesParaMostrar ?? $historiaAtencion->sesionesAtencion;
    $sesiones = $sesionesBase->sortByDesc('fecha')->sortByDesc('id');
    $pendientes = $sesiones->filter(fn ($sesion) => ! $sesion->autorizado || ! $sesion->autorizado_por || ! $sesion->fecha_autorizacion)->count();
    $autorizados = $sesiones->count() - $pendientes;
    $disponiblesParaTratamiento = $sesiones->filter(fn ($sesion) => $sesion->autorizado
        && $sesion->autorizado_por !== null
        && $sesion->fecha_autorizacion !== null
        && $sesion->tratamiento_realizado_id === null)->count();
    $puedeRegistrarAvance = $puedeRegistrarAvance ?? ($esEstudiante && ! $cerrada && $historiaAtencion->autorizado
        && (! $esAvanceDeTratamiento || ! $registro->estaCerrado()));
    $scopeKey = $scopeKey ?? 'historia-'.$historiaAtencion->id;
@endphp

<section class="attention-progress" aria-labelledby="attention-progress-title-{{ $scopeKey }}">
    <header class="attention-progress__header">
        <div>
            <h3 id="attention-progress-title-{{ $scopeKey }}">
                {{ $esAvanceDeTratamiento ? 'Avance del tratamiento' : 'Avances de la historia #'.$historiaAtencion->id }}
            </h3>
            <!-- <p>Estos registros pertenecen a la ficha del paciente y no dependen de un tratamiento ni de su pago.</p> -->
        </div>
        <div class="attention-progress__counts" aria-label="Resumen de avances">
            <span><strong>{{ $sesiones->count() }}</strong> registrados</span>
            <span class="{{ $pendientes > 0 ? 'is-pending' : 'is-complete' }}"><strong>{{ $pendientes }}</strong> por revisar</span>
        </div>
    </header>

    <div class="attention-progress__steps">
        <div class="attention-progress__step {{ $sesiones->isNotEmpty() ? 'is-complete' : 'is-pending' }}">
            <span>1</span>
            <div><strong>Registro cl&iacute;nico</strong><small>{{ $sesiones->isNotEmpty() ? $sesiones->count().' avance(s) registrado(s)' : ($esAvanceDeTratamiento ? 'Registre el primer avance' : 'Registre el avance') }}</small></div>
        </div>
        <div class="attention-progress__step {{ $autorizados > 0 ? 'is-complete' : 'is-pending' }}">
            <span>2</span>
            <div><strong>Revisi&oacute;n docente</strong><small>{{ $autorizados > 0 ? $autorizados.' aprobado(s)' : 'Pendiente de aprobaci&oacute;n' }}</small></div>
        </div>
        <div class="attention-progress__step {{ $autorizados > 0 ? 'is-complete' : 'is-pending' }}">
            <span>3</span>
            <div><strong>{{ $esAvanceDeTratamiento ? 'Tratamiento habilitado' : 'Plan habilitado' }}</strong><small>{{ $esAvanceDeTratamiento ? ($autorizados > 0 ? 'Avance autorizado para este tratamiento' : 'Requiere aprobaci&oacute;n docente') : ($disponiblesParaTratamiento > 0 ? $disponiblesParaTratamiento.' avance(s) disponible(s) para tratamientos' : ($autorizados > 0 ? 'Todos los avances aprobados ya fueron asignados' : 'Requiere un avance aprobado')) }}</small></div>
        </div>
    </div>

    @if(! $historiaAtencion->autorizado)
        <div class="alert alert-warning">La historia debe estar autorizada antes de registrar avances.</div>
    @elseif($puedeAutorizarAvances && $pendientes > 0)
        <div class="alert alert-info">Hay {{ $pendientes }} avance(s) pendiente(s) de revisi&oacute;n docente.</div>
    @elseif($sesiones->isNotEmpty() && $autorizados === 0)
        <div class="alert alert-warning">El docente debe aprobar un avance para habilitar tratamientos, insumos y estudios radiol&oacute;gicos.</div>
    @endif

    @if(! $esAvanceDeTratamiento && $esEstudiante && ! $cerrada && $autorizados > 0)
        @canany(['solicitudes-insumos.crear', 'solicitudes-insumos.gestionar', 'insumos.gestionar'])
            <div class="seguimiento-actions">
                <button type="button" class="btn btn-sm btn-secondary" data-solicitar-designado data-historia="{{ $historiaAtencion->id }}">Solicitar insumos</button>
            </div>
        @endcanany
    @endif

    @if($puedeRegistrarAvance)
        @canany(['historias.editar', 'historias.gestionar'])
            <div class="attention-progress__composer">
                <div class="attention-progress__composer-copy">
                    <h4>{{ $esAvanceDeTratamiento ? 'Registrar avance del tratamiento' : 'Registrar avance de la historia' }}</h4>
                    <p>{{ $esAvanceDeTratamiento ? 'Cada registro queda vinculado exclusivamente a este tratamiento. Registra el diagn&oacute;stico y la acci&oacute;n cl&iacute;nica para enviarlos a revisi&oacute;n docente.' : 'Registra el diagn&oacute;stico y la acci&oacute;n cl&iacute;nica. Quedar&aacute; pendiente de revisi&oacute;n docente.' }}</p>
                </div>
                <form action="{{ route('sesiones-atencion.store', $historiaAtencion->id) }}" method="POST" class="form-grid" data-form-atencion data-estudiante-form data-seguimiento-form>
                    @csrf
                    @if($esAvanceDeTratamiento)
                        <input type="hidden" name="tratamiento_realizado_id" value="{{ $tratamientoId }}">
                    @endif
                    <div class="form-group">
                        <label for="avance-fecha-{{ $scopeKey }}">Fecha de atenci&oacute;n</label>
                        <input id="avance-fecha-{{ $scopeKey }}" name="fecha" type="date" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="avance-diagnostico-{{ $scopeKey }}">Diagn&oacute;stico</label>
                        <textarea id="avance-diagnostico-{{ $scopeKey }}" name="diagnostico" class="form-control" rows="3" required maxlength="5000" placeholder="Registre el diagn&oacute;stico cl&iacute;nico."></textarea>
                    </div>
                    <div class="form-group">
                        <label for="avance-accion-clinica-{{ $scopeKey }}">Acci&oacute;n cl&iacute;nica</label>
                        <textarea id="avance-accion-clinica-{{ $scopeKey }}" name="accion_clinica" class="form-control" rows="3" required maxlength="5000" placeholder="Describa el procedimiento o la acci&oacute;n realizada."></textarea>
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
                        <span class="badge {{ $sesion->autorizado ? ($sesion->tratamiento_realizado_id ? 'badge-success' : 'badge-info') : 'badge-warning' }}">{{ ! $sesion->autorizado ? 'Pendiente de revisi&oacute;n' : ($sesion->tratamiento_realizado_id ? 'Asignado a tratamiento' : 'Disponible para propuesta') }}</span>
                    </header>

                    <dl class="attention-progress__clinical-data">
                        <div><dt>Diagn&oacute;stico</dt><dd>{{ $sesion->diagnostico ?: 'No registrado' }}</dd></div>
                        <div><dt>Acci&oacute;n cl&iacute;nica</dt><dd>{{ $sesion->accion_clinica ?: $sesion->descripcion }}</dd></div>
                    </dl>

                    @unless($esEstudiante)
                        <p class="attention-progress__meta">
                            Estudiante: {{ $sesion->estudiante?->nombre_completo ?? $historiaAtencion->estudiante?->nombre_completo ?? 'Sin asignar' }}
                            <span aria-hidden="true">&middot;</span>
                            Docente: {{ $sesion->docente?->nombre_completo ?? $historiaAtencion->docente?->nombre_completo ?? 'Sin asignar' }}
                        </p>
                    @endunless

                    @if($sesion->observacion_docente)
                        <div class="attention-progress__observation"><strong>Observaci&oacute;n docente</strong><p>{{ $sesion->observacion_docente }}</p></div>
                    @endif

                    @if($sesion->autorizador)
                        <p class="attention-progress__meta">Revisado por {{ $sesion->autorizador->nombre_completo }} el {{ $sesion->fecha_autorizacion?->format('d/m/Y H:i') }}.</p>
                    @endif

                    @if(! $sesion->autorizado && $puedeAutorizarAvances)
                        <form action="{{ route('sesiones-atencion.autorizar', $sesion->id) }}" method="POST" class="attention-progress__review" data-form-atencion data-estudiante-form data-seguimiento-form>
                            @csrf
                            <div class="form-group">
                                <label for="avance-observacion-{{ $scopeKey }}-{{ $sesion->id }}">Observaci&oacute;n docente <span class="text-muted">(opcional)</span></label>
                                <textarea id="avance-observacion-{{ $scopeKey }}-{{ $sesion->id }}" name="observacion_docente" class="form-control" rows="2" maxlength="2000"></textarea>
                            </div>
                            <button type="submit" class="btn btn-sm btn-primary"><x-icono nombre="autorizar" /> Autorizar avance</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <div class="attention-progress__empty">
                <x-icono nombre="avance" />
                <div><strong>{{ $esAvanceDeTratamiento ? 'Sin avance registrado para este tratamiento' : 'Sin avances registrados' }}</strong><p>{{ $esAvanceDeTratamiento ? 'El estudiante puede registrar el primer avance de este tratamiento.' : 'El estudiante puede registrar el primer avance directamente en esta historia.' }}</p></div>
            </div>
        @endforelse
    </div>
</section>
