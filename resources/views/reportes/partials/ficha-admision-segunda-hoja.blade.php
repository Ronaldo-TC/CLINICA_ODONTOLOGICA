@php
    $nombreEnMayusculas = static function (?string $nombre, string $valorVacio = ''): string {
        $nombreNormalizado = trim((string) $nombre);

        return $nombreNormalizado !== '' ? mb_strtoupper($nombreNormalizado) : $valorVacio;
    };
    $remisionesHabilitadas = $ficha->remisiones->where('habilitado', true);
    $asignacionResponsable = $remisionesHabilitadas
        ->first(fn ($remision) => $remision->estudiante || $remision->docente);
    $estudianteResponsable = $ficha->estudiante ?? $asignacionResponsable?->estudiante;
    $docenteResponsable = $ficha->responsable ?? $asignacionResponsable?->docente;
    $controlesEsterilizacion = $remisionesHabilitadas
        ->flatMap(fn ($remision) => $remision->esterilizaciones ?? collect())
        ->sortByDesc(fn ($control) => $control->fecha_entrega?->format('Y-m-d') ?? $control->id)
        ->take(9)
        ->values();
    $solicitudesInsumos = $remisionesHabilitadas
        ->flatMap(fn ($remision) => $remision->insumosSolicitados ?? collect())
        ->sortByDesc(fn ($solicitud) => $solicitud->fecha_solicitud?->format('Y-m-d') ?? $solicitud->id)
        ->take(10)
        ->values();
    $formatearHora = static fn ($hora): string => $hora ? mb_substr((string) $hora, 0, 5) : '';
    $rutaLogoSegundaHoja = public_path('images/historia/logohistoria.png');
    $logoSegundaHoja = ($esPdf ?? false)
        ? 'data:image/png;base64,'.base64_encode(file_get_contents($rutaLogoSegundaHoja))
        : asset('images/historia/logohistoria.png');
@endphp

<article class="admission-second-sheet">
    <header class="admission-second-sheet__header">
        <img src="{{ $logoSegundaHoja }}" alt="Clínica Odontológica UPEA">
        <div>
            <p>Historia clínica - Clínica Odontológica - UPEA</p>
            <h1>CONTROL DE ESTERILIZACIÓN</h1>
        </div>
        <span>Ficha N.º {{ $ficha->numero_ficha }}</span>
    </header>

    <div class="admission-second-sheet__student">
        <strong>UNIV.:</strong>
        <span>{{ $nombreEnMayusculas($estudianteResponsable?->nombre_completo, '—') }}</span>
    </div>

    <table class="admission-second-sheet__sterilization">
        <thead>
            <tr>
                <th>FECHA</th>
                <th>CANTIDAD<br>(N.º SOBRES)</th>
                <th>HORA<br>ENTREGA</th>
                <th>HORA<br>RECOJO</th>
                <th>PERSONAL<br>RESPONSABLE</th>
                <th>FIRMA DOCENTE</th>
            </tr>
        </thead>
        <tbody>
            @for($indice = 0; $indice < 9; $indice++)
                @php
                    $control = $controlesEsterilizacion->get($indice);
                    $firmaDocente = is_string($control?->firma_docente)
                        && preg_match('/^data:image\/(?:png|jpe?g|webp);base64,[A-Za-z0-9+\/=\r\n]+$/', $control->firma_docente)
                        ? $control->firma_docente
                        : null;
                    $personalResponsable = $control?->receptor
                        ?? $control?->preparador
                        ?? $control?->usuario;
                @endphp
                <tr>
                    <td>{{ $control?->fecha_entrega?->format('d/m/Y') ?? '' }}</td>
                    <td>{{ $control?->cantidad_sobres ?? '' }}</td>
                    <td>{{ $formatearHora($control?->hora_entrega) }}</td>
                    <td>{{ $formatearHora($control?->hora_recojo) }}</td>
                    <td>{{ $nombreEnMayusculas($personalResponsable?->nombre_completo) }}</td>
                    <td>
                        @if($firmaDocente)
                            <img src="{{ $firmaDocente }}" alt="Firma docente">
                        @elseif($control)
                            {{ $nombreEnMayusculas($control->docente?->nombre_completo ?? $docenteResponsable?->nombre_completo) }}
                        @endif
                    </td>
                </tr>
            @endfor
        </tbody>
    </table>

    <h2>SOLICITUD DE INSUMOS</h2>

    <div class="admission-second-sheet__supplies">
        @for($indice = 0; $indice < 10; $indice++)
            @php
                $solicitud = $solicitudesInsumos->get($indice);
                $detalles = $solicitud?->detalles?->take(7) ?? collect();
                $docenteAutoriza = $solicitud?->docente
                    ?? $solicitud?->encargado
                    ?? $docenteResponsable;
            @endphp
            <section class="admission-second-sheet__supply">
                <div class="admission-second-sheet__field">
                    <strong>Fecha:</strong><span>{{ $solicitud?->fecha_solicitud?->format('d/m/Y') ?? '' }}</span>
                </div>
                <div class="admission-second-sheet__field">
                    <strong>Pieza:</strong><span>{{ $solicitud?->pieza ?? '' }}</span>
                </div>
                <div class="admission-second-sheet__field admission-second-sheet__field--treatment">
                    <strong>Tratamiento:</strong><span>{{ $solicitud?->tratamiento?->nombre ?? '' }}</span>
                </div>
                <div class="admission-second-sheet__authorization">
                    <strong>Autorización</strong>
                    <span>{{ $solicitud ? $nombreEnMayusculas($docenteAutoriza?->nombre_completo ?: ($solicitud->autorizado ? 'AUTORIZADO' : 'PENDIENTE')) : '' }}</span>
                </div>
                <div class="admission-second-sheet__items">
                    @forelse($detalles as $detalle)
                        <div>
                            <span>{{ $detalle->insumo?->nombre ?? 'Insumo' }}</span>
                            <b>{{ rtrim(rtrim((string) $detalle->cantidad_solicitada, '0'), '.') }}</b>
                        </div>
                    @empty
                        @if(filled($solicitud?->insumos))
                            <div><span>{{ $solicitud->insumos }}</span></div>
                        @endif
                    @endforelse
                    @for($linea = $detalles->count(); $linea < 7; $linea++)
                        <div></div>
                    @endfor
                </div>
                <div class="admission-second-sheet__delivered">
                    {{ $solicitud ? mb_strtoupper((string) $solicitud->estado) : 'ENTREGADO' }}
                </div>
            </section>
        @endfor
    </div>
</article>
