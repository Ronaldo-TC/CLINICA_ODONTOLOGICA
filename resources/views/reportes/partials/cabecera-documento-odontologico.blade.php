<header class="admission-sheet__header">
    <div @class(['admission-sheet__brand', 'admission-sheet__brand--wide' => $logoDocumentoAmplio ?? false])>
        <img src="{{ $logoDocumento }}" alt="Carrera de Odontología UPEA">
        <div>
            <strong>UPEA</strong>
            <span>Clínica Odontológica</span>
            <!-- <small>Odontología acreditada</small> -->
        </div>
    </div>
    <div class="admission-sheet__heading">
        <p>Historia clínica - Clínica Odontológica - UPEA</p>
        <h1>{{ $tituloLinea1 }}<br>{{ $tituloLinea2 }}</h1>
        <!-- <span>{{ $subtituloDocumento }}</span> -->
    </div>
    <div class="admission-sheet__control">
        <div class="admission-sheet__folio">{{ $codigoDocumento }}</div>
        <div class="admission-sheet__control-body">
            <strong>{{ $tituloControl }}</strong>
            <span>{{ $etiquetaPrimaria }}</span><p>{{ $valorPrimario ?: '—' }}</p>
            <span>{{ $etiquetaSecundaria }}</span><p>{{ $valorSecundario ?: '—' }}</p>
        </div>
    </div>
</header>
