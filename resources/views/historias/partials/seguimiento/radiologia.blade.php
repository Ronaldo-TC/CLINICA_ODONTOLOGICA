@php
    $solicitudesPendientes = $solicitudesRadiologicas->whereIn('estado', ['pendiente', 'observada'])->count();
    $solicitudesAutorizadas = $solicitudesRadiologicas->where('estado', 'autorizada')->count();
    $estudiosDisponibles = $solicitudesRadiologicas->filter(fn ($solicitud) => $solicitud->estudio !== null)->count();
@endphp

<div class="seguimiento-summary">
    <div class="seguimiento-summary__item">
        <span class="seguimiento-summary__label">Paciente</span>
        <span class="seguimiento-summary__value">{{ $registro->paciente?->nombre_completo }}</span>
    </div>
    <div class="seguimiento-summary__item">
        <span class="seguimiento-summary__label">CI</span>
        <span class="seguimiento-summary__value">{{ $registro->paciente?->ci ?: 'Sin registro' }}</span>
    </div>
    <div class="seguimiento-summary__item">
        <span class="seguimiento-summary__label">Cl&iacute;nica</span>
        <span class="seguimiento-summary__value">{{ $registro->clinica?->especialidad }}</span>
    </div>
    <div class="seguimiento-summary__item">
        <span class="seguimiento-summary__label">Docente responsable</span>
        <span class="seguimiento-summary__value">{{ $registro->docente?->nombre_completo ?: 'Sin asignar' }}</span>
    </div>
</div>

<ol class="radiology-flow" aria-label="Flujo de la solicitud radiol&oacute;gica">
    <li class="radiology-flow__step {{ $solicitudesRadiologicas->isNotEmpty() ? 'is-complete' : 'is-current' }}">
        <span>1</span>
        <div><strong>Solicitud</strong><small>El estudiante indica el estudio.</small></div>
    </li>
    <li class="radiology-flow__step {{ $solicitudesAutorizadas > 0 || $estudiosDisponibles > 0 ? 'is-complete' : ($solicitudesPendientes > 0 ? 'is-current' : '') }}">
        <span>2</span>
        <div><strong>Revisi&oacute;n docente</strong><small>Autoriza el estudio y define el costo.</small></div>
    </li>
    <li class="radiology-flow__step {{ $estudiosDisponibles > 0 ? 'is-complete' : ($solicitudesAutorizadas > 0 ? 'is-current' : '') }}">
        <span>3</span>
        <div><strong>Caja y Radiolog&iacute;a</strong><small>Se cobra y luego se realiza el estudio.</small></div>
    </li>
</ol>

@if($cerrada)
    <div class="alert alert-warning">La historia est&aacute; cerrada. Las solicitudes permanecen disponibles solo para consulta.</div>
@elseif(! $registro->autorizado)
    <div class="alert alert-warning">La historia debe estar autorizada antes de solicitar un estudio radiol&oacute;gico.</div>
@endif

@if($puedeSolicitarRadiologia)
    <details class="seguimiento-compose" @if($esEstudiante && $solicitudesRadiologicas->isEmpty()) open @endif>
        <summary>{{ $esEstudiante ? '+ Solicitar un estudio radiológico' : '+ Registrar y autorizar un estudio' }}</summary>
        <form action="{{ route('historias.solicitudes-radiologicas.store', $registro) }}" method="POST" class="radiology-request-form" data-seguimiento-form>
            @csrf
            <div class="form-group radiology-request-form__study">
                <label for="radiologia-descripcion-{{ $registro->id }}">Estudio y motivo <span class="req">*</span></label>
                <input id="radiologia-descripcion-{{ $registro->id }}" class="form-control" name="descripcion"
                    maxlength="150" required placeholder="Ej.: Radiograf&iacute;a periapical de la pieza 16">
                <small>Indica el tipo de estudio, la pieza o zona y el motivo cl&iacute;nico.</small>
            </div>
            @unless($esEstudiante)
                <div class="form-group">
                    <label for="radiologia-costo-{{ $registro->id }}">Costo autorizado (Bs) <span class="req">*</span></label>
                    <input id="radiologia-costo-{{ $registro->id }}" class="form-control" name="costo_autorizado"
                        type="number" min="0.01" max="99999999.99" step="0.01" required>
                </div>
            @endunless
            <div class="radiology-request-form__action">
                <button class="btn btn-primary" type="submit">
                    {{ $esEstudiante ? 'Enviar al docente' : 'Autorizar y enviar a Caja' }}
                </button>
            </div>
        </form>
        <p class="radiology-help">
            {{ $esEstudiante
                ? 'La solicitud no aparecerá en Caja hasta que el docente la autorice y defina el costo.'
                : 'Al registrarla como docente responsable quedará disponible directamente en Caja.' }}
        </p>
    </details>
@endif

<div class="radiology-request-list">
    @forelse($solicitudesRadiologicas as $solicitudRadiologica)
        @php
            $pagoRadiologico = $solicitudRadiologica->resumenPago();
            $estadoClase = match ($solicitudRadiologica->estado) {
                'autorizada' => 'badge-success',
                'observada' => 'badge-warning',
                'rechazada' => 'badge-danger',
                default => 'badge-info',
            };
            $estadoTexto = match ($solicitudRadiologica->estado) {
                'autorizada' => 'Autorizada para Caja',
                'observada' => 'Requiere corrección',
                'rechazada' => 'Rechazada',
                default => 'Pendiente del docente',
            };
        @endphp

        <article class="radiology-request-card">
            <header class="radiology-request-card__header">
                <div>
                    <span class="radiology-request-card__eyebrow">Solicitud #{{ $solicitudRadiologica->id }}</span>
                    <h4>{{ $solicitudRadiologica->descripcion }}</h4>
                    <p>
                        Solicit&oacute; {{ $solicitudRadiologica->solicitante?->nombre_completo ?: 'Usuario no disponible' }}
                        &middot; {{ $solicitudRadiologica->created_at?->format('d/m/Y H:i') }}
                    </p>
                </div>
                <span class="badge {{ $estadoClase }}">{{ $estadoTexto }}</span>
            </header>

            @if($solicitudRadiologica->observacion)
                <div class="radiology-review-note">
                    <strong>Observaci&oacute;n del docente</strong>
                    <p>{{ $solicitudRadiologica->observacion }}</p>
                </div>
            @endif

            @if($solicitudRadiologica->costo_autorizado !== null)
                <div class="radiology-payment-summary">
                    <div><span>Costo</span><strong>Bs {{ number_format($pagoRadiologico['autorizado'], 2) }}</strong></div>
                    <div><span>Pagado</span><strong>Bs {{ number_format($pagoRadiologico['pagado'], 2) }}</strong></div>
                    <div><span>Saldo</span><strong>Bs {{ number_format($pagoRadiologico['saldo'], 2) }}</strong></div>
                    <div><span>Estado</span><strong>{{ ucfirst($pagoRadiologico['estado']) }}</strong></div>
                </div>
            @endif

            @if($puedeRevisarRadiologia && in_array($solicitudRadiologica->estado, ['pendiente', 'observada'], true))
                <div class="radiology-review-panel">
                    <div class="radiology-review-panel__heading">
                        <div><strong>Decisi&oacute;n docente</strong><small>Autoriza para habilitar el cobro en Caja o devuelve la solicitud al estudiante.</small></div>
                    </div>
                    <form action="{{ route('solicitudes-radiologicas.revisar', $solicitudRadiologica) }}" method="POST"
                        class="radiology-authorize-form" data-seguimiento-form>
                        @csrf
                        <input type="hidden" name="accion" value="autorizar">
                        <div class="form-group">
                            <label for="radiologia-autorizar-costo-{{ $solicitudRadiologica->id }}">Costo autorizado (Bs)</label>
                            <input id="radiologia-autorizar-costo-{{ $solicitudRadiologica->id }}" class="form-control"
                                name="costo_autorizado" type="number" min="0.01" max="99999999.99" step="0.01" required>
                        </div>
                        <button class="btn btn-primary" type="submit">Autorizar para Caja</button>
                    </form>
                    <div class="radiology-secondary-decisions">
                        <form action="{{ route('solicitudes-radiologicas.revisar', $solicitudRadiologica) }}" method="POST" data-seguimiento-form>
                            @csrf
                            <input type="hidden" name="accion" value="observar">
                            <label for="radiologia-observar-{{ $solicitudRadiologica->id }}">Correcci&oacute;n solicitada</label>
                            <textarea id="radiologia-observar-{{ $solicitudRadiologica->id }}" class="form-control" name="observacion"
                                maxlength="2000" required placeholder="Indique qu&eacute; debe precisar el estudiante"></textarea>
                            <button class="btn btn-secondary" type="submit">Devolver para corregir</button>
                        </form>
                        <form action="{{ route('solicitudes-radiologicas.revisar', $solicitudRadiologica) }}" method="POST"
                            data-seguimiento-form data-confirm="&iquest;Rechazar definitivamente esta solicitud radiol&oacute;gica?">
                            @csrf
                            <input type="hidden" name="accion" value="rechazar">
                            <label for="radiologia-rechazar-{{ $solicitudRadiologica->id }}">Motivo del rechazo</label>
                            <textarea id="radiologia-rechazar-{{ $solicitudRadiologica->id }}" class="form-control" name="observacion"
                                maxlength="2000" required placeholder="Explique por qu&eacute; no corresponde el estudio"></textarea>
                            <button class="btn btn-danger" type="submit">Rechazar solicitud</button>
                        </form>
                    </div>
                </div>
            @elseif($esEstudiante && $solicitudRadiologica->estado === 'observada'
                && (int) $solicitudRadiologica->solicitante_id === (int) auth()->id() && ! $cerrada)
                <form action="{{ route('solicitudes-radiologicas.reenviar', $solicitudRadiologica) }}" method="POST"
                    class="radiology-correction-form" data-seguimiento-form>
                    @csrf
                    <div class="form-group">
                        <label for="radiologia-corregir-{{ $solicitudRadiologica->id }}">Solicitud corregida</label>
                        <input id="radiologia-corregir-{{ $solicitudRadiologica->id }}" class="form-control" name="descripcion"
                            maxlength="150" required value="{{ $solicitudRadiologica->descripcion }}">
                    </div>
                    <button class="btn btn-primary" type="submit">Corregir y reenviar</button>
                </form>
            @endif

            <footer class="radiology-request-card__footer">
                @if($solicitudRadiologica->estudio)
                    <span class="radiology-stage-message is-ready">Resultado disponible con {{ $solicitudRadiologica->estudio->archivos_count }} archivo(s).</span>
                    <a class="btn btn-sm btn-secondary" href="{{ route('radiologia.visor', $solicitudRadiologica->estudio) }}">Ver estudio</a>
                @elseif($solicitudRadiologica->estado === 'autorizada' && $pagoRadiologico['estado'] === 'pagado')
                    <span class="radiology-stage-message is-ready">Pago completo. Radiolog&iacute;a ya puede registrar el estudio.</span>
                @elseif($solicitudRadiologica->estado === 'autorizada')
                    <span class="radiology-stage-message">Autorizada y disponible en Caja. Falta completar el pago.</span>
                @elseif($solicitudRadiologica->estado === 'pendiente')
                    <span class="radiology-stage-message">A&uacute;n no pasa a Caja: espera la revisi&oacute;n del docente.</span>
                @endif
            </footer>
        </article>
    @empty
        <div class="empty-state radiology-empty">
            <strong>No hay solicitudes radiol&oacute;gicas</strong>
            <p>Cuando se registre una, aqu&iacute; aparecer&aacute;n su revisi&oacute;n docente, pago y resultado.</p>
        </div>
    @endforelse
</div>
