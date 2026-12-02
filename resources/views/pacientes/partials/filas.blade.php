@forelse ($items as $paciente)
@php
    $solicitudDirecta = $paciente->ultimaSolicitudRadiologicaDirecta;
    $estudioRadiologico = $solicitudDirecta?->estudio;
    $estudioDisponible = $estudioRadiologico?->archivos?->isNotEmpty() ?? false;
    $solicitudEnProceso = $solicitudDirecta && ! $estudioDisponible;
    $pagoRadiologico = $solicitudDirecta?->resumenPago();

    $estadoRadiologico = null;
    if ($solicitudDirecta && $solicitudDirecta->costo_autorizado === null) {
        $estadoRadiologico = 'Solicitud realizada · pendiente de Caja';
    } elseif ($solicitudDirecta && ($pagoRadiologico['estado'] ?? null) === 'parcial') {
        $estadoRadiologico = 'Pago parcial · falta completar el pago';
    } elseif ($solicitudDirecta && ($pagoRadiologico['estado'] ?? null) !== 'pagado') {
        $estadoRadiologico = 'Pendiente de pago en Caja';
    } elseif ($solicitudDirecta && ! $estudioRadiologico) {
        $estadoRadiologico = 'Pagado · pendiente de realizar el estudio';
    } elseif ($solicitudDirecta && ! $estudioDisponible) {
        $estadoRadiologico = 'Estudio realizado · pendiente de imágenes';
    } elseif ($estudioDisponible) {
        $estadoRadiologico = 'Estudio radiológico disponible';
    }
@endphp
<tr class="patient-row" data-id="{{ $paciente->id }}">
    <td colspan="7">
        <article class="patient-card">
            <div class="patient-card__identity">
                <div class="avatar patient-card__avatar">{{ $paciente->iniciales }}</div>
                <div class="patient-card__identity-copy">
                    <strong class="patient-card__name">{{ $paciente->nombre_completo }}</strong>
                    <div class="patient-card__details">
                        <span class="patient-card__ci">CI {{ $paciente->ci ?: 'no registrado' }}</span>
                        <span class="patient-card__separator" aria-hidden="true"></span>
                        <span>{{ $paciente->genero ?: 'Género no registrado' }}</span>
                        <span class="patient-card__separator" aria-hidden="true"></span>
                        <span>{{ $paciente->edad !== null ? $paciente->edad.' años' : 'Edad no registrada' }}</span>
                    </div>
                    @if($estadoRadiologico)
                    <small class="patients-radiology-status {{ $estudioDisponible ? 'is-ready' : 'is-pending' }}">
                        {{ $estadoRadiologico }}
                    </small>
                    @endif
                </div>
            </div>

            <div class="patient-card__metrics" aria-label="Resumen clínico">
                <div class="patient-card__metric">
                    <span class="patient-card__metric-icon">{{ $paciente->admisiones_count ?? 0 }}</span>
                    <span><strong>Admisiones</strong><small>registradas</small></span>
                </div>
                <div class="patient-card__metric">
                    <span class="patient-card__metric-icon">{{ $paciente->historias_clinicas_count ?? 0 }}</span>
                    <span><strong>Historias</strong><small>clínicas</small></span>
                </div>
            </div>

            <div class="actions patient-card__actions">
            @canany(['admisiones.crear', 'admisiones.gestionar'])
            <a href="{{ route('admisiones.create', ['paciente_id' => $paciente->id]) }}"
                class="btn btn-sm patient-card__main-action {{ $estudioDisponible ? 'patients-admission-ready' : ($solicitudEnProceso ? 'btn-danger' : 'btn-primary') }}">
                <x-icono nombre="ficha" /> Nueva admisión
            </a>

            <!-- @if(! $solicitudEnProceso)
            <button type="button" class="btn btn-sm btn-secondary patient-card__radiology-action" data-action="solicitar-radiologia"
                data-id="{{ $paciente->id }}" data-nombre="{{ $paciente->nombre_completo }}">
                {{ $estudioDisponible ? 'Solicitar otra radiología' : 'Solicitar radiología' }}
            </button>
            @endif -->
            @endcanany

            @can('pacientes.editar')
            <button type="button" class="btn btn-sm btn-secondary patient-card__edit" data-action="editar"
                data-id="{{ $paciente->id }}" aria-label="Editar {{ $paciente->nombre_completo }}" title="Editar">
                <x-icono nombre="editar" /> <span class="sr-only">Editar</span>
            </button>
            @endcan

            @can('pacientes.eliminar')
            <button type="button" class="btn btn-sm patient-card__delete" data-action="eliminar" data-id="{{ $paciente->id }}"
                data-nombre="{{ $paciente->nombre_completo }}" aria-label="Eliminar {{ $paciente->nombre_completo }}" title="Eliminar">
                <x-icono nombre="eliminar" /> <span class="sr-only">Eliminar</span>
            </button>
            @endcan
            </div>
        </article>
    </td>
</tr>
@empty
<tr class="patient-row">
    <td colspan="7">
        <div class="patients-empty">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                <circle cx="12" cy="7" r="4" />
            </svg>
            <strong>No hay pacientes registrados</strong>
            <p>Pruebe modificando los filtros o registre un paciente nuevo.</p>
        </div>
    </td>
</tr>
@endforelse
