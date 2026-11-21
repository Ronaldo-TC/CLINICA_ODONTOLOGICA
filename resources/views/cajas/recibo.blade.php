<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/png" href="{{ asset('images/login/logo.png') }}">
    <title>Recibo #{{ $caja->recibo }} · Clínica Odontológica UPEA</title>
    <style>
        :root {
            color-scheme: light;
            --ink: #111827;
            --brand: #087f79;
            --brand-dark: #06645f;
            --line: #d6e3df;
            --paper: #fff;
            --surface: #f4f8f7;
            --shadow: 0 18px 50px rgb(22 59 55 / 16%);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: linear-gradient(145deg, #edf4f2 0%, #e5eeeb 100%);
            color: var(--ink);
            font-family: Arial, sans-serif;
        }

        .receipt-actions {
            width: min(100% - 24px, 215.9mm);
            margin: 18px auto 12px;
            padding: 12px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border: 1px solid rgb(8 127 121 / 14%);
            border-radius: 14px;
            background: rgb(255 255 255 / 88%);
            box-shadow: 0 8px 24px rgb(22 59 55 / 8%);
            backdrop-filter: blur(8px);
        }

        .receipt-actions__group {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .receipt-actions p {
            margin: 0;
            color: #526460;
            font-size: 13px;
            line-height: 1.4;
        }

        .receipt-actions a,
        .receipt-actions button {
            border: 1px solid var(--line);
            border-radius: 9px;
            padding: 10px 16px;
            background: #fff;
            color: var(--ink);
            font: 700 14px Arial, sans-serif;
            text-decoration: none;
            cursor: pointer;
            transition: border-color .2s ease, box-shadow .2s ease, color .2s ease, transform .2s ease;
        }

        .receipt-actions .primary {
            background: var(--brand);
            border-color: var(--brand);
            color: #fff;
        }

        .receipt-actions a:hover,
        .receipt-actions button:hover {
            border-color: var(--brand);
            color: var(--brand-dark);
            box-shadow: 0 5px 14px rgb(8 127 121 / 15%);
            transform: translateY(-1px);
        }

        .receipt-actions .primary:hover {
            background: var(--brand-dark);
            color: #fff;
        }

        .receipt-actions a:focus-visible,
        .receipt-actions button:focus-visible {
            outline: 3px solid rgb(8 127 121 / 22%);
            outline-offset: 2px;
        }

        .receipt-page {
            position: relative;
            width: min(calc(100vw - 24px), 215.9mm);
            aspect-ratio: 215.9 / 279.4;
            margin: 0 auto 24px;
            overflow: hidden;
            border: 1px solid rgb(23 61 57 / 10%);
            border-radius: 4px;
            background: var(--paper);
            box-shadow: var(--shadow);
        }

        .receipt-sheet {
            position: relative;
            width: 100%;
            height: 50%;
            overflow: hidden;
            background: #fff;
        }

        .receipt-cut-guide {
            position: absolute;
            top: 50%;
            right: 0;
            left: 0;
            z-index: 4;
            border-top: 1px dashed #a9b8b4;
            color: #64746f;
            font-size: 10px;
            line-height: 1;
            text-align: center;
        }

        .receipt-cut-guide span {
            position: relative;
            top: -6px;
            padding: 0 8px;
            background: #fff;
        }

        .receipt-template {
            position: absolute;
            inset: 0;
            z-index: 0;
            display: block;
            width: 100%;
            height: 100%;
            object-fit: fill;
        }

        .receipt-sheet.preview-data-only .receipt-template {
            opacity: 0;
        }

        .receipt-value {
            position: absolute;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 0;
            height: 4.2%;
            overflow: hidden;
            color: #111;
            font-size: clamp(8px, 1.15vw, 18px);
            font-weight: 700;
            font-variant-numeric: lining-nums tabular-nums;
            font-feature-settings: "lnum" 1, "tnum" 1;
            line-height: 1.05;
            text-align: center;
            white-space: nowrap;
        }

        .receipt-value--numero {
            left: 59.5%;
            top: 11.5%;
            width: 18%;
            height: 5.5%;
            justify-content: flex-start;
            gap: .35em;
            overflow: visible;
            color: var(--ink);
            font-size: clamp(10px, 1.25vw, 10px);
            line-height: 1;
        }

        .receipt-number__label,
        .receipt-number__value {
            display: inline-block;
            flex: 0 0 auto;
            line-height: 1;
            white-space: nowrap;
        }

        .receipt-number__label {
            font-weight: 800;
        }

        .receipt-number__value {
            color: #c40000;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 1.5em;
            font-weight: 800;
            font-variant-numeric: lining-nums tabular-nums;
            font-feature-settings: "lnum" 1, "tnum" 1;
            letter-spacing: 0;
            vertical-align: baseline;
        }

        .receipt-value--dia {
            left: 58.5%;
            top: 21.2%;
            width: 5.7%;
        }

        .receipt-value--mes {
            left: 64.3%;
            top: 21.2%;
            width: 5.7%;
        }

        .receipt-value--anio {
            left: 70.1%;
            top: 21.2%;
            width: 6.2%;
        }

        .receipt-value--importe {
            left: 81.2%;
            top: 20.7%;
            width: 12.5%;
            height: 5%;
            font-size: clamp(9px, 1.45vw, 22px);
        }

        .receipt-value--paciente {
            left: 31.5%;
            top: 29.4%;
            width: 22%;
        }

        .receipt-value--paciente-documento {
            left: 54%;
            top: 29.4%;
            width: 12.5%;
        }

        .receipt-value--paciente-nacimiento {
            left: 67%;
            top: 29.4%;
            width: 16%;
        }

        .receipt-value--paciente-edad {
            left: 83.5%;
            top: 29.4%;
            width: 9.5%;
        }

        .receipt-value--estudiante {
            left: 10.5%;
            top: 35.8%;
            width: 68%;
        }

        .receipt-value--curso {
            left: 13.2%;
            top: 42.1%;
            width: 18.5%;
        }

        .receipt-value--docente {
            left: 36%;
            top: 42.1%;
            width: 47.5%;
        }

        .receipt-value--orden {
            left: 8.6%;
            top: 52.7%;
            width: 83.8%;
            height: 5%;
            justify-content: flex-start;
            padding: 0 .8%;
        }

        .receipt-value--orden-con-ficha-rx {
            width: 62%;
        }

        .receipt-value--ficha-rx {
            left: 71%;
            top: 52.7%;
            width: 21.4%;
            height: 5%;
            justify-content: flex-end;
            padding-right: .8%;
        }

        .receipt-value--letras {
            left: 17%;
            top: 62.8%;
            width: 64%;
            height: 5%;
            justify-content: flex-start;
        }

        .receipt-value--centavos {
            left: 81.2%;
            top: 62.8%;
            width: 6.2%;
            height: 5%;
            background: #fff;
            font-size: clamp(8px, 1.2vw, 18px);
        }

        .receipt-value--total {
            left: 18.4%;
            top: 70.4%;
            width: 16.7%;
            height: 5.8%;
            font-size: clamp(9px, 1.5vw, 23px);
        }

        .receipt-value--cuenta {
            left: 46.2%;
            top: 70.4%;
            width: 16.6%;
            height: 5.8%;
            font-size: clamp(9px, 1.5vw, 23px);
        }

        .receipt-value--saldo {
            left: 72.3%;
            top: 70.4%;
            width: 15.8%;
            height: 5.8%;
            font-size: clamp(9px, 1.5vw, 23px);
        }

        .receipt-value--responsable {
            left: 59%;
            top: 81.5%;
            width: 30%;
        }

        .receipt-value--responsable-ci {
            left: 67%;
            top: 91%;
            width: 15%;
        }

        .receipt-value--estudiante-firma {
            left: 5.5%;
            top: 81.5%;
            width: 42%;
        }

        .receipt-value--estudiante-ci {
            left: 20%;
            top: 91%;
            width: 20%;
        }

        .receipt-value,
        .receipt-number__label,
        .receipt-number__value {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11pt;
        }

        .void-watermark {
            position: absolute;
            inset: 42% auto auto 50%;
            z-index: 3;
            transform: translate(-50%, -50%) rotate(-18deg);
            border: .45vw solid rgb(180 35 24 / 45%);
            padding: .6vw 1.5vw;
            color: rgb(180 35 24 / 45%);
            font-size: clamp(24px, 5vw, 72px);
            font-weight: 900;
            letter-spacing: .4vw;
            pointer-events: none;
        }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        @media (max-width:720px) {
            .receipt-actions {
                align-items: flex-start;
                flex-direction: column;
            }

            .receipt-actions__group {
                width: 100%;
            }

            .receipt-actions a,
            .receipt-actions button {
                flex: 1;
                text-align: center;
            }
        }

        @page {
            size: 215.9mm 279.4mm;
            margin: 0;
        }

        @media print {

            html,
            body {
                width: 215.9mm;
                height: 279.4mm;
                margin: 0;
                background: #fff;
            }

            .receipt-actions,
            .receipt-cut-guide,
            .sr-only {
                display: none !important;
            }

            .receipt-page {
                width: 215.9mm;
                height: 279.4mm;
                margin: 0;
                border: 0;
                border-radius: 0;
                box-shadow: none;
            }

            .receipt-sheet {
                width: 215.9mm;
                height: 139.7mm;
            }

            .receipt-template {
                display: none !important;
            }

            .receipt-value {
                font-size: 11pt;
            }

            .receipt-value--numero {
                font-size: 11pt;
            }

            .receipt-number__value {
                font-size: 11pt;
            }

            .receipt-value--importe,
            .receipt-value--total,
            .receipt-value--cuenta,
            .receipt-value--saldo {
                font-size: 11pt;
            }

            .receipt-value--centavos {
                font-size: 11pt;
            }
        }
    </style>
</head>

<body>
    <nav class="receipt-actions" aria-label="Acciones del recibo">
        <p>Vista previa en hoja carta. El recibo ocupa la mitad superior.</p>
        <div class="receipt-actions__group">
            <a href="{{ route('cajas.index') }}">Volver</a>
            <button type="button" id="alternarFormato">Ver solo datos</button>
            <button type="button" class="primary" onclick="imprimirRecibo()">Imprimir solo datos</button>
        </div>
    </nav>

    <main class="receipt-page" aria-label="Hoja carta con recibo en la mitad superior">
        <section class="receipt-sheet" id="reciboImprimible">
            <img class="receipt-template" src="{{ asset('images/recibos/formato-upea.png') }}" alt="Formato institucional de recibo UPEA">

            @unless($caja->habilitada)
            <div class="void-watermark" aria-hidden="true">ANULADO</div>
            @endunless

            <span class="receipt-value receipt-value--numero">
                <span class="receipt-number__label">Nro:</span>
                <span class="receipt-number__value">{{ $formato['numero'] }}</span>
            </span>
            <span class="receipt-value receipt-value--dia">{{ $formato['dia'] }}</span>
            <span class="receipt-value receipt-value--mes">{{ $formato['mes'] }}</span>
            <span class="receipt-value receipt-value--anio">{{ $formato['anio'] }}</span>
            <span class="receipt-value receipt-value--importe">{{ $formato['importe'] }}</span>
            <span class="receipt-value receipt-value--paciente">{{ $formato['paciente'] }}</span>
            <span class="receipt-value receipt-value--paciente-documento">C.I. {{ $formato['paciente_ci'] }}</span>
            <span class="receipt-value receipt-value--paciente-nacimiento">F.N. {{ $formato['paciente_fecha_nacimiento'] }}</span>
            <span class="receipt-value receipt-value--paciente-edad">{{ $formato['paciente_edad'] }}</span>
            <span class="receipt-value receipt-value--estudiante">{{ $formato['estudiante'] }}</span>
            <span class="receipt-value receipt-value--curso">{{ $formato['curso'] }}</span>
            <span class="receipt-value receipt-value--docente">{{ $formato['docente'] }}</span>
            <span @class([
                'receipt-value',
                'receipt-value--orden',
                'receipt-value--orden-con-ficha-rx' => $formato['numero_estudio_radiologico'] !== '',
            ])>{{ $formato['orden_trabajo'] }}</span>
            @if($formato['numero_estudio_radiologico'] !== '')
            <span class="receipt-value receipt-value--ficha-rx">FICHA RX N.º {{ $formato['numero_estudio_radiologico'] }}</span>
            @endif
            <span class="receipt-value receipt-value--letras">{{ $formato['importe_letras'] }}</span>
            <!-- <span class="receipt-value receipt-value--centavos">{{ $formato['centavos'] }}/100</span> -->
            <span class="receipt-value receipt-value--total">{{ $formato['total'] }}</span>
            <span class="receipt-value receipt-value--cuenta">{{ $formato['a_cuenta'] }}</span>
            <span class="receipt-value receipt-value--saldo">{{ $formato['saldo'] }}</span>
            <span class="receipt-value receipt-value--estudiante-firma">{{ $formato['estudiante'] }}</span>
            <span class="receipt-value receipt-value--estudiante-ci">{{ $formato['estudiante_ci'] }}</span>
            <span class="receipt-value receipt-value--responsable">{{ $formato['responsable'] }}</span>
            <span class="receipt-value receipt-value--responsable-ci">{{ $formato['responsable_ci'] }}</span>

            <div class="sr-only">
                <h1>Recibo de pago</h1>
                <p>{{ $caja->tipo === 'radiologia' ? 'Estudio radiológico' : ($caja->tipo === 'plan_clinico' ? 'Plan clínico consolidado' : 'Tratamiento clínico') }}</p>
                <p>Ficha de admisión {{ $ficha ? '#'.$ficha : '—' }}</p>
                <p>Importe recibido Bs {{ number_format((float) $caja->cancelado, 2) }}</p>
                <p>Total abonado Bs {{ number_format($totalPagado, 2) }}</p>
                <p>Saldo Bs {{ number_format($saldo, 2) }}</p>
            </div>
        </section>
        <div class="receipt-cut-guide" aria-hidden="true"><span>Línea de corte · mitad de hoja carta</span></div>
    </main>

    <script>
        const botonFormato = document.getElementById('alternarFormato');
        const recibo = document.getElementById('reciboImprimible');
        botonFormato.addEventListener('click', () => {
            const soloDatos = recibo.classList.toggle('preview-data-only');
            botonFormato.textContent = soloDatos ? 'Ver formulario completo' : 'Ver solo datos';
        });

        function imprimirRecibo() {
            window.print();
        }
    </script>
</body>

</html>
