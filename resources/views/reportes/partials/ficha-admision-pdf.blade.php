@php
    $pacienteFicha = $ficha->paciente ?? $paciente ?? null;
    $nombreEnMayusculas = static function (?string $nombre, string $valorVacio = '—'): string {
        $nombreNormalizado = trim((string) $nombre);

        return $nombreNormalizado !== '' ? mb_strtoupper($nombreNormalizado) : $valorVacio;
    };
    $apellidos = $nombreEnMayusculas(
        collect([$pacienteFicha?->apellido_paterno, $pacienteFicha?->apellido_materno])->filter()->implode(' '),
    );
    $sexo = match (mb_strtolower((string) $pacienteFicha?->genero)) {
        'm', 'masculino' => 'Masculino',
        'f', 'femenino' => 'Femenino',
        default => $pacienteFicha?->genero ?: '—',
    };
    $asignacionResponsable = $ficha->remisiones
        ->where('habilitado', true)
        ->first(fn ($remision) => $remision->estudiante || $remision->docente);
    $estudianteResponsable = $ficha->estudiante ?? $asignacionResponsable?->estudiante;
    $docenteResponsable = $ficha->responsable ?? $asignacionResponsable?->docente;
    $areas = $ficha->remisiones->where('habilitado', true)->pluck('clinica.especialidad')->filter()->unique()->implode(', ');
    $valorBooleano = static fn (?bool $valor): string => $valor === null ? '—' : ($valor ? 'Sí' : 'No');
    $marcaSeleccionada = static fn (bool $seleccionada): string => $seleccionada ? '×' : '';
    $odontogramaComponenteId = 'ficha-odontograma-'.$ficha->id;
    $rutaLogoFicha = public_path('images/historia/logohistoria.png');
    $logoFicha = ($esPdf ?? false)
        ? 'data:image/png;base64,'.base64_encode(file_get_contents($rutaLogoFicha))
        : asset('images/historia/logohistoria.png');
    $fechaFicha = $ficha->fecha_admision?->format('d/m/Y') ?? $ficha->created_at?->format('d/m/Y') ?? '—';
    $estadoFisico = mb_strtolower(trim((string) $ficha->gpe));
@endphp

<article class="report-admission admission-sheet">
    <div class="admission-sheet__frame">
        @include('reportes.partials.cabecera-documento-odontologico', [
            'logoDocumento' => $logoFicha,
            'logoDocumentoAmplio' => true,
            'tituloLinea1' => 'Clínica de Admisión',
            'tituloLinea2' => 'Ficha Odontológica',
            'subtituloDocumento' => 'Evaluación inicial y derivación clínica',
            'codigoDocumento' => 'N.º '.$ficha->numero_ficha,
            'tituloControl' => 'Operación responsable',
            'etiquetaPrimaria' => 'Univ.',
            'valorPrimario' => $nombreEnMayusculas($estudianteResponsable?->nombre_completo),
            'etiquetaSecundaria' => 'Docente responsable',
            'valorSecundario' => $nombreEnMayusculas($docenteResponsable?->nombre_completo),
        ])

        <section class="admission-sheet__section" aria-labelledby="identificacion-ficha">
            <div class="admission-sheet__section-heading">
                <h2 id="identificacion-ficha">Identificación y contacto del paciente</h2>
                <span>Fecha: {{ $fechaFicha }}</span>
            </div>
            <div class="admission-sheet__fields admission-sheet__fields--name">
                <div class="admission-sheet__field"><strong>Apellidos</strong><span>{{ $apellidos }}</span></div>
                <div class="admission-sheet__field"><strong>Nombres</strong><span>{{ $nombreEnMayusculas($pacienteFicha?->nombre) }}</span></div>
                <div class="admission-sheet__field"><strong>C.I.</strong><span>{{ $pacienteFicha?->ci ?: '—' }}</span></div>
            </div>
            <div class="admission-sheet__fields admission-sheet__fields--demographic">
                <div class="admission-sheet__field"><strong>Edad</strong><span>{{ $pacienteFicha?->edad !== null ? $pacienteFicha->edad.' años' : '—' }}</span></div>
                <div class="admission-sheet__field"><strong>Sexo</strong><span>{{ $sexo }}</span></div>
                <div class="admission-sheet__field"><strong>Fecha de nacimiento</strong><span>{{ $pacienteFicha?->fecha_nacimiento?->format('d/m/Y') ?? '—' }}</span></div>
                <div class="admission-sheet__field"><strong>Estado civil</strong><span>{{ $ficha->estado_civil ?: '—' }}</span></div>
            </div>
            <div class="admission-sheet__fields admission-sheet__fields--contact">
                <div class="admission-sheet__field"><strong>Ocupación</strong><span>{{ $ficha->ocupacion ?: '—' }}</span></div>
                <div class="admission-sheet__field"><strong>Dirección</strong><span>{{ $ficha->direccion ?: '—' }}</span></div>
                <div class="admission-sheet__field"><strong>Teléfono</strong><span>{{ $ficha->telefono ?: '—' }}</span></div>
            </div>
            <div class="admission-sheet__field admission-sheet__field--wide"><strong>En caso de emergencia</strong><span>{{ $ficha->emergencia ?: '—' }}</span></div>
        </section>

        <section class="admission-sheet__section admission-sheet__anamnesis" aria-labelledby="anamnesis-ficha">
            <div class="admission-sheet__section-heading">
                <h2 id="anamnesis-ficha">Anamnesis</h2>
                <span>Consulta inicial</span>
            </div>
            <div class="admission-sheet__narrative">
                <strong>Motivo de la consulta</strong>
                <p>{{ $ficha->motivo_consulta ?: $ficha->motivoConsulta?->nombre ?: '—' }}</p>
            </div>
            <div class="admission-sheet__narrative">
                <strong>Historia de la enfermedad actual</strong>
                <p>{{ $ficha->historia_enfermedad_actual ?: '—' }}</p>
            </div>
        </section>

        <section class="admission-sheet__section admission-sheet__clinical" aria-labelledby="evaluacion-ficha">
            <div class="admission-sheet__section-heading">
                <h2 id="evaluacion-ficha">Evaluación clínica general</h2>
                <span>Examen físico</span>
            </div>
            <div class="admission-sheet__clinical-line">
                <strong>Estado físico general</strong>
                @foreach(['bueno' => 'Bueno', 'regular' => 'Regular', 'malo' => 'Malo'] as $valor => $etiqueta)
                    <span class="admission-sheet__option"><i>{{ $marcaSeleccionada($estadoFisico === $valor) }}</i>{{ $etiqueta }}</span>
                @endforeach
                <span><b>Peso:</b> {{ filled($ficha->peso_kg) ? $ficha->peso_kg.' kg' : '—' }}</span>
                <span><b>Talla:</b> {{ filled($ficha->talla_mts) ? $ficha->talla_mts.' m' : '—' }}</span>
            </div>
            <div class="admission-sheet__clinical-line admission-sheet__clinical-line--vitals">
                <strong>Signos vitales</strong>
                <span><b>T:</b> {{ filled($ficha->temperatura_c) ? $ficha->temperatura_c.' °C' : '—' }}</span>
                <span><b>Pulso:</b> {{ filled($ficha->pulso) ? $ficha->pulso.'/min' : '—' }}</span>
                <span><b>P.A.:</b> {{ $ficha->presion_arterial ? $ficha->presion_arterial.' mmHg' : '—' }}</span>
                <span><b>F.R.:</b> {{ filled($ficha->frecuencia_respiratoria) ? $ficha->frecuencia_respiratoria.' c/min' : '—' }}</span>
            </div>
            <div class="admission-sheet__clinical-line">
                <strong>Examen extraoral</strong>
                <span><b>Asimetría facial:</b> {{ $valorBooleano($ficha->asimetria_facial) }}</span>
                <span><b>Cambio de color:</b> {{ $valorBooleano($ficha->cambio_color) }}</span>
                <span><b>Abultamiento:</b> {{ $valorBooleano($ficha->abultamiento) }}</span>
            </div>
            <div class="admission-sheet__clinical-line">
                <strong>Ganglios cervicales</strong>
                <span>{{ $ficha->ganglios_palpables === null ? '—' : ($ficha->ganglios_palpables ? 'Palpables' : 'No palpables') }}</span>
                <span class="admission-sheet__grow"><b>Obs.:</b> {{ $ficha->cn ?: $ficha->ee ?: '—' }}</span>
            </div>
        </section>

        <div class="admission-sheet__exam-grid">
            <section class="admission-form__odontogram">
                <header class="admission-sheet__panel-heading">
                    <h2>Odontograma clínico</h2>
                    <span>Dentición {{ mb_strtolower($ficha->odontograma_denticion ?? 'adulto') }}</span>
                </header>
                <div class="admission-sheet__odontogram-body">
                    <x-odontograma :valor="$ficha->odontograma_pintado" :denticion="$ficha->odontograma_denticion ?? 'adulto'" :lectura="true" :mostrar-leyenda="false" :id="$odontogramaComponenteId" :imagenes="$imagenesOdontograma ?? []" :es-pdf="$esPdf ?? false" />
                </div>
            </section>

            <aside class="admission-sheet__oral-panels" aria-label="Evaluación oral complementaria">
                <section class="admission-sheet__oral-panel">
                    <h2>ATM</h2>
                    <p><strong>Ruidos articulares:</strong> {{ $valorBooleano($ficha->ruidos_articulares) }}</p>
                    <p><strong>Observación:</strong> {{ $ficha->atm ?: '—' }}</p>
                </section>
                <section class="admission-sheet__oral-panel">
                    <h2>Mucosa bucal</h2>
                    <p>{{ $ficha->bm_estado ?: '—' }}</p>
                    <p><strong>Observación:</strong> {{ $ficha->bm ?: '—' }}</p>
                </section>
                <section class="admission-sheet__oral-panel">
                    <h2>Mucosa gingival</h2>
                    <p>{{ $ficha->gm_estado ?: '—' }}</p>
                    <p><strong>Observación:</strong> {{ $ficha->gm ?: '—' }}</p>
                </section>
                <section class="admission-sheet__oral-panel admission-sheet__oral-panel--calculus">
                    <h2>Cálculos</h2>
                    <p>{{ $ficha->calculo ?: '—' }}</p>
                </section>
            </aside>
        </div>

        <section class="admission-sheet__section admission-sheet__outcome" aria-labelledby="hallazgos-ficha">
            <div class="admission-sheet__section-heading">
                <h2 id="hallazgos-ficha">Hallazgos, diagnóstico y derivación</h2>
                <span>Plan inicial</span>
            </div>
            <div class="admission-sheet__result-field"><strong>Pieza(s) dental(es)</strong><span>{{ $ficha->pieza_dental ?: '—' }}</span></div>
            <div class="admission-sheet__result-field"><strong>Diagnóstico(s) presuntivo(s)</strong><span>{{ $ficha->diagnostico ?: '—' }}</span></div>
            <div class="admission-sheet__result-field"><strong>Área(s) derivada(s)</strong><span>{{ $areas ?: $ficha->area_derivada ?: '—' }}</span></div>
            <div class="admission-sheet__result-field"><strong>Examen complementario requerido</strong><span>{{ $ficha->examen ?: '—' }}</span></div>
        </section>

        <footer class="admission-sheet__consent">
            <div>
                <h2>Declaración y consentimiento informado</h2>
                <P>DECLARO QUE HE CONTESTADO TODAS LAS PREGUNTAS CON HONESTIDAD Y EN BASE A MI CONOCIMIENTO. ACEPTO SER DERIVADO(A) A LA ESPECIALIDAD QUE CORRESPONDE. HE SIDO INFORMADO(A) SOBRE EL USO DE LOS DATOS REGISTRADOS Y FOTOGRAFÍAS CON FINES DIDÁCTICOS Y/O DE INVESTIGACIÓN, CONFORME A LOS CONSENTIMIENTOS OTORGADOS.</P>
                <!-- <div class="admission-sheet__consent-status">
                    <span>Datos: <strong>{{ $ficha->consentimiento_datos ? 'Sí' : 'No' }}</strong></span>
                    <span>Fotografías: <strong>{{ $ficha->consentimiento_fotografias ? 'Sí' : 'No' }}</strong></span>
                    <span>Investigación: <strong>{{ $ficha->consentimiento_investigacion ? 'Sí' : 'No' }}</strong></span>
                </div> -->
            </div>
            <div class="admission-sheet__signatures">
                <div class="admission-sheet__signature">
                    @if($ficha->firma_imagen)
                        <img src="{{ $ficha->firma_imagen }}" alt="Firma del paciente o responsable">
                    @endif
                    <strong>Firma del paciente o responsable</strong>
                </div>
                <div class="admission-sheet__signature">
                    <strong>C.I.</strong>
                    <span>{{ $pacienteFicha?->ci ?: '—' }}</span>
                </div>
            </div>
        </footer>
    </div>
</article>
