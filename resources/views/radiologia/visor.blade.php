@extends('layouts.app')
@section('title', 'Radiografías y visor DICOM')
@section('content')
<div class="card">
    @unless($modoAdmision)
    <div class="card-header">
        <h2>Estudio #{{ $registro->id }} · {{ $registro->descripcion }}</h2>
        <a class="btn btn-secondary" href="{{ route('radiologia.index') }}">Volver</a>
    </div>
    @endunless
    <div class="card-body">
        <p class="radiologia-estudio-meta">{{ $registro->paciente?->nombre_completo }} · {{ $registro->clinica?->especialidad }} · {{ $registro->fecha_toma?->format('d/m/Y') }}</p>
        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

        @if(!$modoAdmision && auth()->user()->hasAnyRole(['admin', 'subadmin', 'director', 'radiologia']) && auth()->user()->canAny(['radiologias.editar', 'radiologias.gestionar']))
        <form action="{{ route('radiologia.archivos.store', $registro->id) }}" method="POST" enctype="multipart/form-data" class="radiologia-upload-card">
            @csrf
            <div class="radiologia-upload-card__heading">
                <div>
                    <h3>Radiograf&iacute;as y series DICOM</h3>
                </div>
                <span class="radiologia-upload-card__badge">Hasta 200 archivos</span>
            </div>
            <p class="radiologia-upload-card__description">Adjunta radiograf&iacute;as periapicales en JPG/PNG o una serie completa de tomograf&iacute;a en formato DICOM.</p>

            <div class="file-upload" data-file-upload data-max-files="200" data-max-size="52428800" data-empty-label="Ning&uacute;n archivo seleccionado">
                <label class="sr-only" id="estudio-archivos-label" for="estudio-archivos">Archivos del estudio radiol&oacute;gico</label>
                <input id="estudio-archivos" name="archivos[]" type="file" accept=".dcm,application/dicom,image/jpeg,image/png" multiple required class="file-dropzone__input" data-file-input>
                <div class="file-dropzone file-dropzone--large" data-file-dropzone role="button" tabindex="0" aria-labelledby="estudio-archivos-label estudio-archivos-titulo" aria-describedby="estudio-archivos-ayuda estudio-archivos-estado">
                    <span class="file-dropzone__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 16V4" />
                            <path d="m7 9 5-5 5 5" />
                            <path d="M20 15v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-4" />
                        </svg>
                    </span>
                    <span class="file-dropzone__copy">
                        <strong id="estudio-archivos-titulo">Arrastra aqu&iacute; las im&aacute;genes o la serie DICOM</strong>
                        <span>Puedes soltar varios archivos al mismo tiempo</span>
                    </span>
                    <span class="file-dropzone__action">Seleccionar archivos</span>
                </div>
                <p id="estudio-archivos-estado" class="file-dropzone__status" data-file-status role="status" aria-live="polite">Ning&uacute;n archivo seleccionado</p>
                <ul class="file-dropzone__list" data-file-list hidden></ul>
                <p id="estudio-archivos-ayuda" class="radiologia-upload-card__hint">JPG, PNG o DICOM (.dcm) &middot; m&aacute;ximo 50 MB por archivo.</p>
            </div>

            <div class="radiologia-upload-card__actions">
                <button class="btn btn-primary">Guardar archivos del estudio</button>
            </div>
        </form>
        @endif

        <section id="visor-radiologia" data-imagenes="{{ $imagenes->toJson() }}" aria-label="Visor de radiología">
            <div class="radiologia-visor-heading">
                <h3>{{ $modoAdmision ? $registro->descripcion.' · ' : 'Visor del ' }}estudio #{{ $registro->id }}</h3>
                <button type="button" class="btn btn-secondary" id="dicom-pantalla" aria-pressed="false">Pantalla completa</button>
            </div>
            <div class="radiologia-visor-layout">
                <div class="radiologia-visor-panel">
                    <label for="dicom-serie">Imagen o serie DICOM</label>
                    <select id="dicom-serie" class="form-control"></select>
                    <p>Herramienta del ratón</p>
                    <div class="radiologia-visor-tools">
                        @foreach(['WindowLevel' => 'Contraste', 'Zoom' => 'Zoom', 'Pan' => 'Mover', 'Length' => 'Distancia', 'Angle' => 'Ángulo', 'RectangleROI' => 'Área rectangular', 'EllipticalROI' => 'Área elíptica', 'Probe' => 'Valor de píxel', 'Eraser' => 'Borrar medida'] as $herramienta => $etiqueta)
                        <button type="button" class="btn btn-sm btn-secondary" data-tool="{{ $herramienta }}" aria-pressed="{{ $herramienta === 'WindowLevel' ? 'true' : 'false' }}" @if(!in_array($herramienta, ['WindowLevel', 'Zoom', 'Pan'])) data-dicom-only @endif>{{ $etiqueta }}</button>
                        @endforeach
                    </div>
                    <p>Vista de la imagen</p>
                    <div class="radiologia-visor-tools">
                        @foreach(['acercar' => 'Zoom +', 'alejar' => 'Zoom −', 'ajustar' => 'Ajustar imagen', 'girar-izquierda' => 'Girar −90°', 'girar-derecha' => 'Girar +90°', 'espejo-horizontal' => 'Espejo horizontal', 'espejo-vertical' => 'Espejo vertical', 'invertir' => 'Invertir colores', 'reset' => 'Restablecer'] as $accion => $etiqueta)
                        <button type="button" class="btn btn-sm btn-secondary" id="dicom-{{ $accion }}" data-view-action>{{ $etiqueta }}</button>
                        @endforeach
                        <button type="button" class="btn btn-sm btn-secondary" id="dicom-limpiar-medidas" data-dicom-only>Borrar medidas del corte</button>
                    </div>
                    <div class="radiologia-visor-campos">
                        <label for="dicom-ventana">Ventana DICOM</label>
                        <select id="dicom-ventana" class="form-control" data-dicom-only>
                            <option value="original">Original del archivo</option>
                            <option value="hueso">Hueso · WW 2000 / WL 500</option>
                            <option value="tejidos">Tejidos blandos · WW 400 / WL 40</option>
                            <option value="personalizada">Personalizada</option>
                        </select>
                        <label for="dicom-ww">Ancho de ventana (WW)</label>
                        <input type="number" id="dicom-ww" class="form-control" min="1" step="1" data-dicom-only>
                        <label for="dicom-wl">Nivel de ventana (WL)</label>
                        <input type="number" id="dicom-wl" class="form-control" step="1" data-dicom-only>
                        <label for="radiografia-brillo">Brillo JPG/PNG</label>
                        <input type="range" id="radiografia-brillo" min="25" max="250" value="100" data-image-only>
                        <label for="radiografia-contraste">Contraste JPG/PNG</label>
                        <input type="range" id="radiografia-contraste" min="25" max="300" value="100" data-image-only>
                    </div>
                    <p class="radiologia-visor-help">DICOM: rueda para recorrer cortes; botón derecho para mover. Distancias y áreas usan la escala del archivo. JPG/PNG: rueda para acercar. Las medidas se mantienen durante esta sesión del visor.</p>
                </div>
                <div class="radiologia-visor-main">
                    <p id="dicom-estado" role="status" aria-live="polite">Cargando estudio…</p>
                    <div class="radiologia-visor-stage">
                        <div id="dicom-viewport" tabindex="0" aria-label="Visor DICOM" hidden></div>
                        <div id="radiografia-viewport" tabindex="0" aria-label="Visor de radiografías JPG/PNG" hidden><img id="radiografia-imagen" alt="Radiografía del estudio" draggable="false"></div>
                    </div>
                    <div class="radiologia-visor-navigation">
                        <button type="button" class="btn btn-sm btn-secondary" id="dicom-anterior">Anterior</button>
                        <output id="dicom-contador" aria-live="polite">Sin imagen</output>
                        <button type="button" class="btn btn-sm btn-secondary" id="dicom-siguiente">Siguiente</button>
                        <button type="button" class="btn btn-sm btn-secondary" id="dicom-reproducir" data-dicom-only aria-pressed="false">Reproducir</button>
                        <label for="dicom-fps">Velocidad</label>
                        <select id="dicom-fps" class="form-control" data-dicom-only><option value="2">2 cortes/s</option><option value="5" selected>5 cortes/s</option><option value="10">10 cortes/s</option></select>
                    </div>
                    <label for="dicom-corte">Corte</label>
                    <input id="dicom-corte" type="range" min="0" max="0" value="0" disabled>
                </div>
            </div>
        </section>

        <div class="radiologia-archivos-resumen radiology-files">
            @foreach($archivos as $archivo)
            <div>
                @if(in_array($archivo->extension, ['png','jpg','jpeg']))
                <a href="{{ route('radiologia.archivos.ver', [$registro->id, $archivo->id]) }}"><img class="radiology-file-preview" src="{{ route('radiologia.archivos.ver', [$registro->id, $archivo->id]) }}" alt="{{ $archivo->nombre_original }}"></a>
                @else
                <a href="{{ route('radiologia.archivos.ver', [$registro->id, $archivo->id]) }}">{{ $archivo->nombre_original }}</a>
                @endif
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if(\App\Support\RecursosFrontend::compilado('resources/js/radiologia-visor.js'))
    @vite('resources/js/radiologia-visor.js')
@else
    <script type="module" src="{{ asset('js/radiologia-basica.js') }}"></script>
@endif
@endpush
