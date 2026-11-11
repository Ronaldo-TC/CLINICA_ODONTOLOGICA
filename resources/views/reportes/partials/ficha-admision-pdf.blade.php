@php
    $pacienteFicha = $ficha->paciente ?? $paciente ?? null;
    $apellidos = collect([$pacienteFicha?->apellido_paterno, $pacienteFicha?->apellido_materno])->filter()->implode(' ');
    $sexo = match (mb_strtolower((string) $pacienteFicha?->genero)) {
        'm', 'masculino' => 'Masculino',
        'f', 'femenino' => 'Femenino',
        default => $pacienteFicha?->genero ?: '—',
    };
    $areas = $ficha->remisiones->where('habilitado', true)->pluck('clinica.especialidad')->filter()->unique()->implode(', ');
    $valorBooleano = static fn (?bool $valor): string => $valor === null ? '—' : ($valor ? 'Sí' : 'No');
    $odontogramaComponenteId = 'ficha-odontograma-'.$ficha->id;
    $logoFicha = ($esPdf ?? false)
        ? 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('images/login/logo.png')))
        : asset('images/login/logo.png');
@endphp

<article class="report-admission admission-form">
    <div class="admission-form__accent" aria-hidden="true"></div>
    <header class="admission-form__header">
        <div class="admission-form__logo-cell">
            <img class="admission-form__logo" src="{{ $logoFicha }}" alt="Clínica Odontológica UPEA">
        </div>
        <div class="admission-form__title-cell">
            <p class="admission-form__institution">Historia clínica · Clínica Odontológica · UPEA</p>
            <h1 class="admission-form__title">Clínica de Admisión<br>Ficha Odontológica</h1>
            <p class="admission-form__subtitle">Evaluación inicial, diagnóstico presuntivo y derivación clínica</p>
        </div>
        <div class="admission-form__responsible">
            <div class="admission-form__responsible-title">Operación responsable</div>
            <div class="admission-form__responsible-row"><span>Univ.</span>{{ $ficha->estudiante?->nombre_completo ?? '—' }}</div>
            <div class="admission-form__responsible-row"><span>Docente responsable</span>{{ $ficha->responsable?->nombre_completo ?? '—' }}</div>
            <div class="admission-form__folio">Ficha N.º {{ str_pad((string) $ficha->id, 5, '0', STR_PAD_LEFT) }}</div>
        </div>
    </header>

    <section class="admission-form__card" aria-labelledby="datos-paciente-titulo">
        <header class="admission-form__card-heading">
            <span class="admission-form__card-index">01</span>
            <h2 class="admission-form__card-title" id="datos-paciente-titulo">Identificación y contacto del paciente</h2>
            <span class="admission-form__card-meta">C.I. {{ $pacienteFicha?->ci ?: '—' }}</span>
        </header>
        <div class="admission-form__card-body">
        <div class="admission-form__row admission-form__row--2">
            <div class="admission-form__field"><span class="admission-form__field-label">Apellidos:</span><span class="admission-form__field-value">{{ $apellidos ?: '—' }}</span></div>
            <div class="admission-form__field"><span class="admission-form__field-label">Nombres:</span><span class="admission-form__field-value">{{ $pacienteFicha?->nombre ?: '—' }}</span></div>
        </div>
        <div class="admission-form__row admission-form__row--4">
            <div class="admission-form__field"><span class="admission-form__field-label">Edad:</span><span class="admission-form__field-value">{{ $pacienteFicha?->edad !== null ? $pacienteFicha->edad.' años' : '—' }}</span></div>
            <div class="admission-form__field"><span class="admission-form__field-label">Sexo:</span><span class="admission-form__field-value">{{ $sexo }}</span></div>
            <div class="admission-form__field"><span class="admission-form__field-label">Fecha de nacimiento:</span><span class="admission-form__field-value">{{ $pacienteFicha?->fecha_nacimiento?->format('d/m/Y') ?? '—' }}</span></div>
            <div class="admission-form__field"><span class="admission-form__field-label">Estado civil:</span><span class="admission-form__field-value">{{ $ficha->estado_civil ?: '—' }}</span></div>
        </div>
        <div class="admission-form__row admission-form__row--contact">
            <div class="admission-form__field"><span class="admission-form__field-label">Ocupación:</span><span class="admission-form__field-value">{{ $ficha->ocupacion ?: '—' }}</span></div>
            <div class="admission-form__field"><span class="admission-form__field-label">Dirección:</span><span class="admission-form__field-value">{{ $ficha->direccion ?: '—' }}</span></div>
            <div class="admission-form__field"><span class="admission-form__field-label">Teléfono:</span><span class="admission-form__field-value">{{ $ficha->telefono ?: '—' }}</span></div>
        </div>
        <div class="admission-form__row">
            <div class="admission-form__field"><span class="admission-form__field-label">En caso de emergencia:</span><span class="admission-form__field-value">{{ $ficha->emergencia ?: '—' }}</span></div>
        </div>
        </div>
    </section>

    <section class="admission-form__card" aria-labelledby="anamnesis-titulo">
        <header class="admission-form__card-heading">
            <span class="admission-form__card-index">02</span>
            <h2 class="admission-form__card-title" id="anamnesis-titulo">Anamnesis</h2>
            <span class="admission-form__card-meta">Consulta inicial</span>
        </header>
        <div class="admission-form__card-body">
            <div class="admission-form__text-block">
                <h3 class="admission-form__section-title">Motivo de la consulta</h3>
                <p class="admission-form__text admission-form__text--single">{{ $ficha->motivo_consulta ?: $ficha->motivoConsulta?->nombre ?: '—' }}</p>
            </div>
            <div class="admission-form__text-block">
                <h3 class="admission-form__section-title">Historia de la enfermedad actual</h3>
                <p class="admission-form__text">{{ $ficha->historia_enfermedad_actual ?: '—' }}</p>
            </div>
            <div class="admission-form__text-block">
                <h3 class="admission-form__section-title">Antecedentes patológicos personales</h3>
                <p class="admission-form__text admission-form__text--single">{{ $ficha->antecedentes ?: '—' }}</p>
            </div>
        </div>
    </section>

    <section class="admission-form__card" aria-labelledby="evaluacion-clinica-titulo">
        <header class="admission-form__card-heading">
            <span class="admission-form__card-index">03</span>
            <h2 class="admission-form__card-title" id="evaluacion-clinica-titulo">Evaluación clínica general</h2>
            <span class="admission-form__card-meta">Examen físico</span>
        </header>
        <div class="admission-form__card-body">
        <div class="admission-form__clinical-row">
        <section class="admission-form__panel">
            <h3 class="admission-form__section-title">Estado físico general</h3>
            <div class="admission-form__checks">
                @foreach(['Bueno', 'Regular', 'Malo'] as $estadoFisico)
                    <span class="admission-form__check"><span class="admission-form__box">{{ mb_strtolower((string) $ficha->gpe) === mb_strtolower($estadoFisico) ? '×' : '' }}</span>{{ $estadoFisico }}</span>
                @endforeach
                <span><strong>Peso:</strong> {{ filled($ficha->peso_kg) ? $ficha->peso_kg.' kg' : '—' }}</span>
            </div>
        </section>
        <section class="admission-form__panel">
            <h3 class="admission-form__section-title">Signos vitales</h3>
            <div class="admission-form__checks">
                <span><strong>T:</strong> {{ filled($ficha->temperatura_c) ? $ficha->temperatura_c.' °C' : '—' }}</span>
                <span><strong>Pulso:</strong> {{ filled($ficha->pulso) ? $ficha->pulso.'/min' : '—' }}</span>
                <span><strong>P.A.:</strong> {{ $ficha->presion_arterial ? $ficha->presion_arterial.' mmHg' : '—' }}</span>
                <span><strong>F.R.:</strong> {{ filled($ficha->frecuencia_respiratoria) ? $ficha->frecuencia_respiratoria.' c/min' : '—' }}</span>
            </div>
        </section>
        </div>

    <div class="admission-form__exams">
        <section class="admission-form__panel">
            <h3 class="admission-form__section-title">Examen extraoral y ganglios cervicales</h3>
            <div class="admission-form__exam-line"><strong>Asimetría facial</strong><span>{{ $valorBooleano($ficha->asimetria_facial) }}</span><strong>Cambio de color</strong><span>{{ $valorBooleano($ficha->cambio_color) }}</span><strong>Abultamiento</strong><span>{{ $valorBooleano($ficha->abultamiento) }}</span></div>
            <div class="admission-form__exam-line"><strong>Ganglios cervicales</strong><span>{{ $ficha->ganglios_palpables === null ? '—' : ($ficha->ganglios_palpables ? 'Palpables' : 'No palpables') }}</span><strong>Obs.</strong><span>{{ $ficha->cn ?: $ficha->ee ?: '—' }}</span></div>
        </section>
        <section class="admission-form__panel">
            <h3 class="admission-form__section-title">Articulación temporomandibular (ATM)</h3>
            <div class="admission-form__exam-line"><strong>Ruidos articulares</strong><span>{{ $valorBooleano($ficha->ruidos_articulares) }}</span></div>
            <div class="admission-form__exam-line"><strong>Obs.</strong><span>{{ $ficha->atm ?: '—' }}</span></div>
        </section>
    </div>
        </div>
    </section>

    <section class="admission-form__odontogram">
        <header class="admission-form__odontogram-heading">
            <h2 class="admission-form__odontogram-title">04 · Odontograma clínico</h2>
            <span class="admission-form__odontogram-meta">Dentición {{ mb_strtolower($ficha->odontograma_denticion ?? 'adulto') }}</span>
        </header>
        <div class="admission-form__odontogram-body">
        <x-odontograma :valor="$ficha->odontograma_pintado" :denticion="$ficha->odontograma_denticion ?? 'adulto'" :lectura="true" :mostrar-leyenda="false" :id="$odontogramaComponenteId" :imagenes="$imagenesOdontograma ?? []" :es-pdf="$esPdf ?? false" />
        </div>
    </section>

    <section class="admission-form__card" aria-labelledby="hallazgos-titulo">
        <header class="admission-form__card-heading">
            <span class="admission-form__card-index">05</span>
            <h2 class="admission-form__card-title" id="hallazgos-titulo">Hallazgos, diagnóstico y derivación</h2>
            <span class="admission-form__card-meta">Plan inicial</span>
        </header>
        <div class="admission-form__card-body">
        <div class="admission-form__clinical-row">
        <section class="admission-form__panel">
            <h3 class="admission-form__section-title">Mucosa bucal</h3>
            <div class="admission-form__exam-line"><span>{{ $ficha->bm_estado ?: '—' }}</span></div>
            <div class="admission-form__exam-line"><strong>Obs.</strong><span>{{ $ficha->bm ?: '—' }}</span></div>
        </section>
        <section class="admission-form__panel">
            <h3 class="admission-form__section-title">Mucosa gingival y cálculos</h3>
            <div class="admission-form__exam-line"><span>{{ $ficha->gm_estado ?: '—' }}</span><strong>Cálculos</strong><span>{{ $ficha->calculo ?: '—' }}</span></div>
            <div class="admission-form__exam-line"><strong>Obs.</strong><span>{{ $ficha->gm ?: '—' }}</span></div>
        </section>
        </div>

    <section>
        <div class="admission-form__bottom-field"><strong>Pieza(s) dental(es):</strong><span>{{ $ficha->pieza_dental ?: '—' }}</span></div>
        <div class="admission-form__bottom-field"><strong>Diagnóstico(s) presuntivo(s):</strong><span>{{ $ficha->diagnostico ?: '—' }}</span></div>
        <div class="admission-form__bottom-field"><strong>Área(s) derivada(s):</strong><span>{{ $areas ?: $ficha->area_derivada ?: '—' }}</span></div>
        <div class="admission-form__bottom-field"><strong>Examen complementario requerido:</strong><span>{{ $ficha->examen ?: '—' }}</span></div>
    </section>
        </div>
    </section>

    <div class="admission-form__consent-wrap">
        <h2 class="admission-form__consent-title">Declaración y consentimiento informado</h2>
        <p class="admission-form__consent">Declaro que he contestado todas las preguntas con honestidad y en base a mi conocimiento. Acepto ser derivado(a) a la especialidad que corresponde. He sido informado(a) sobre el uso de los datos registrados y fotografías con fines didácticos y/o de investigación, conforme a los consentimientos otorgados.</p>
        <div class="admission-form__consent-status">
            <span>Datos: <strong>{{ $ficha->consentimiento_datos ? 'Sí' : 'No' }}</strong></span>
            <span>Fotografías: <strong>{{ $ficha->consentimiento_fotografias ? 'Sí' : 'No' }}</strong></span>
            <span>Investigación: <strong>{{ $ficha->consentimiento_investigacion ? 'Sí' : 'No' }}</strong></span>
        </div>
    </div>
    <div class="admission-form__signatures">
        <div class="admission-form__signature">
            @if($ficha->firma_imagen)<img src="{{ $ficha->firma_imagen }}" alt="Firma del paciente o responsable">@endif
            Firma del paciente o responsable · C.I. {{ $pacienteFicha?->ci ?: '—' }}
        </div>
        <div class="admission-form__signature">Fecha de admisión: {{ $ficha->fecha_admision?->format('d/m/Y') ?? $ficha->created_at?->format('d/m/Y') ?? '—' }}</div>
    </div>
</article>
