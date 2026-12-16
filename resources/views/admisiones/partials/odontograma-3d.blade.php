<section id="adm-odontograma-3d" data-model-url="{{ asset('models/odontograma.glb') }}" aria-label="Editor de odontograma 3D">
    <div class="odontograma-3d-heading">
        <p>Selecciona una condición y haz clic para marcar. Arrastra para girar, usa la rueda para acercar y el botón derecho para desplazar; un clic derecho borra la pieza. Los cambios se guardan al registrar la admisión.</p>
        <button type="button" class="btn btn-secondary" id="adm-3d-pantalla" aria-pressed="false">Pantalla completa</button>
    </div>
    <div class="odontograma-3d-layout">
    <div class="odontograma-3d-panel" aria-label="Herramientas de marcado y vista">
    <div class="form-grid">
        <div class="form-group">
            <label for="adm-3d-denticion">Dentición</label>
            <select id="adm-3d-denticion" class="form-control">
                <option value="adulto">Adulto · 32 piezas</option>
                <option value="infantil">Infantil · 20 piezas</option>
                <option value="mixto">Mixto · ambas denticiones</option>
            </select>
        </div>
        <div class="form-group">
            <label for="adm-3d-pieza">Pieza dental (FDI)</label>
            <select id="adm-3d-pieza" class="form-control"></select>
        </div>
        <div class="form-group">
            <label for="adm-3d-modo">Aplicar a</label>
            <select id="adm-3d-modo" class="form-control">
                <option value="cara">Una cara</option>
                <option value="marca">Diente completo · marca</option>
            </select>
        </div>
        <div class="form-group">
            <label for="adm-3d-cara">Cara</label>
            <select id="adm-3d-cara" class="form-control">
                <option value="o">O · Oclusal / incisal</option>
                <option value="m">M · Mesial</option>
                <option value="d">D · Distal</option>
                <option value="v">V · Vestibular</option>
                <option value="l">L · Lingual / palatina</option>
            </select>
        </div>
        <div class="form-group">
            <label for="adm-3d-condicion">Condición</label>
            <select id="adm-3d-condicion" class="form-control">
                @foreach(config('odontograma.condiciones') as $codigo => $condicion)
                    <option value="{{ $codigo }}">{{ $condicion['etiqueta'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="adm-3d-color">Color de la marca</label>
            <select id="adm-3d-color" class="form-control">
                <option value="rojo">Rojo</option>
                <option value="azul">Azul</option>
            </select>
        </div>
    </div>
    <div class="odontograma-3d-tools" aria-label="Condiciones dentales">
        @foreach(config('odontograma.condiciones') as $codigo => $condicion)
            <button type="button" data-3d-herramienta="{{ $codigo }}" aria-pressed="false" style="--tool-color:{{ $condicion['color'] ?? '#dc2626' }}">{{ $condicion['etiqueta'] }}</button>
        @endforeach
    </div>
    <div class="odontograma-3d-caras" aria-label="Caras de la pieza seleccionada">
        @foreach(['v' => 'Vestibular', 'm' => 'Mesial', 'o' => 'Oclusal / incisal', 'd' => 'Distal', 'l' => 'Lingual / palatina'] as $cara => $etiqueta)
            <button type="button" data-3d-cara="{{ $cara }}" title="{{ $etiqueta }}" aria-label="Marcar cara {{ $etiqueta }}">{{ strtoupper($cara) }}</button>
        @endforeach
    </div>
    <div class="odontograma-3d-actions">
        <button type="button" class="btn btn-primary" id="adm-3d-aplicar" disabled>Aplicar condición</button>
        <button type="button" class="btn btn-secondary" id="adm-3d-extraer" disabled>Marcar ausente / extraído</button>
        <button type="button" class="btn btn-secondary" id="adm-3d-restaurar" disabled>Restaurar pieza / borrar</button>
        <button type="button" class="btn btn-secondary" id="adm-3d-limpiar">Limpiar dentición visible</button>
        <button type="button" class="btn btn-secondary" id="adm-3d-centrar">Centrar vista</button>
        <button type="button" class="btn btn-secondary" id="adm-3d-enfocar" disabled>Acercar a la pieza</button>
        <button type="button" class="btn btn-secondary" id="adm-3d-deshacer" disabled>Deshacer</button>
        <button type="button" class="btn btn-secondary" id="adm-3d-rehacer" disabled>Rehacer</button>
    </div>
    <div class="odontograma-3d-actions">
        <label><input type="checkbox" id="adm-3d-encias" checked> Encías</label>
        <label><input type="checkbox" id="adm-3d-raices"> Raíces</label>
        <label><input type="checkbox" id="adm-3d-huesos"> Huesos</label>
        <label><input type="checkbox" id="adm-3d-numeros" checked> Números FDI</label>
        <label><input type="checkbox" id="adm-3d-pintar" checked> Pintar con clic</label>
        <label><input type="checkbox" id="adm-3d-girar"> Giro automático</label>
        <label><input type="checkbox" id="adm-3d-suelo" checked> Fondo con suelo</label>
    </div>
    <div class="form-group">
        <label for="adm-3d-vista">Vista del modelo</label>
        <select id="adm-3d-vista" class="form-control">
            <option value="perspectiva">Perspectiva</option>
            <option value="frontal">Frontal</option>
            <option value="superior">Desde arriba</option>
            <option value="inferior">Desde abajo</option>
            <option value="derecha">Lateral derecha</option>
            <option value="izquierda">Lateral izquierda</option>
            <option value="posterior">Posterior</option>
        </select>
    </div>
    <div class="odontograma-3d-actions">
        <button type="button" class="btn btn-secondary" id="adm-3d-acercar" aria-label="Acercar modelo">Zoom +</button>
        <button type="button" class="btn btn-secondary" id="adm-3d-alejar" aria-label="Alejar modelo">Zoom −</button>
    </div>
    <div class="form-group">
        <label for="adm-3d-iluminacion">Iluminación</label>
        <input type="range" id="adm-3d-iluminacion" min="0.5" max="1.5" step="0.1" value="1">
    </div>
    <div id="adm-3d-resumen" aria-live="polite"></div>
    </div>
    <div class="odontograma-3d-viewport">
    <div class="odontograma-3d-stage">
        <canvas id="adm-3d-canvas" aria-label="Modelo dental 3D; también puede seleccionar la pieza y la cara con los controles del formulario"></canvas>
    </div>
    <p id="adm-3d-status" role="status" aria-live="polite">Cargando modelo dental 3D…</p>
    </div>
    </div>
    <span class="form-error" data-error-for="odontograma_pintado"></span>
</section>

@push('scripts')
    @if(\App\Support\RecursosFrontend::threeLocal())
        <x-three-importmap />
        <script type="module" src="{{ asset('js/odontograma-admision.js') }}"></script>
    @elseif(\App\Support\RecursosFrontend::compilado('resources/js/odontograma-admision.js'))
        @vite('resources/js/odontograma-admision.js')
    @else
        <script type="module" src="{{ asset('js/odontograma/admision-fallback.js') }}"></script>
    @endif
@endpush
