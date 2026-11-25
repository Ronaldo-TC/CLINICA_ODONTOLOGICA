@extends('layouts.app')

@section('title', 'Seguimiento de esterilización')

@section('content')
@php
    $activo = $registro->habilitada && !$registro->fecha_recojo;
    $estaLista = $registro->estaListaParaRecojo();
    $fechaLista = $registro->fecha_lista_recojo ?? $cicloActual?->fecha_liberacion;
    $responsableLista = $registro->listoPor?->nombre_completo ?? $cicloActual?->responsableLiberacion?->nombre_completo;
@endphp

<div class="dashboard-toolbar">
    <div class="toolbar-info">
        <span class="toolbar-dot live"></span>
        <span>Solicitud #{{ $registro->id }} · {{ $registro->estado_proceso }}</span>
    </div>
    <div class="toolbar-actions">
        <a class="btn btn-secondary" href="{{ route('esterilizacion.index') }}">Volver a esterilización</a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-auto-close">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<div class="card">
    <div class="card-header">
        <div>
            <h2>Solicitud de esterilización</h2>
            <p>Un seguimiento breve para solicitar, recibir, avisar y confirmar el recojo.</p>
        </div>
        <span class="badge badge-info">{{ $registro->estado_proceso }}</span>
    </div>
    <div class="card-body">
        <div class="form-grid">
            <div><strong>Estudiante o interno</strong><br>{{ $registro->estudiante?->nombre_completo ?? 'Sin estudiante' }}<br><small>CI: {{ $registro->estudiante?->ci ?? 'Sin registrar' }}</small></div>
            <div><strong>Paciente</strong><br>{{ $registro->historiaClinica?->paciente?->nombre_completo ?? 'Sin paciente' }}</div>
            <div><strong>Clínica</strong><br>{{ $registro->clinica?->especialidad ?? 'Sin clínica' }}</div>
            <div><strong>Sobres solicitados</strong><br>{{ $registro->cantidad_sobres }}</div>
            <div><strong>Solicitud realizada</strong><br>{{ $registro->created_at?->format('d/m/Y H:i') }}</div>
        </div>
        @if($registro->descripcion)<p><strong>Descripción:</strong> {{ $registro->descripcion }}</p>@endif
        @if($registro->info)<p><strong>Información adicional:</strong> {{ $registro->info }}</p>@endif
        <div class="alert alert-info">Esta solicitud está vinculada al historial clínico del paciente y no requiere autorización docente.</div>
        @if(!$registro->habilitada)<div class="alert alert-warning">Esta solicitud está deshabilitada y no admite movimientos.</div>@endif
    </div>
</div>

<div class="card mt-16">
    <div class="card-header"><h2>Estado del proceso</h2></div>
    <div class="card-body">
        <div class="form-grid">
            <div>
                <span class="badge badge-success">1</span>
                <strong>Solicitud enviada</strong>
                <p>El estudiante registró la clínica y {{ $registro->cantidad_sobres }} sobres.</p>
            </div>
            <div>
                <span class="badge {{ $registro->fecha_entrega ? 'badge-success' : 'badge-muted' }}">2</span>
                <strong>Recepción</strong>
                <p>@if($registro->fecha_entrega)Aceptada con {{ $registro->sobres_recibidos }} sobres el {{ $registro->fecha_entrega->format('d/m/Y') }} a las {{ $registro->hora_entrega }} por {{ $registro->receptor?->nombre_completo }}.@else Pendiente de entregar los sobres en Esterilización.@endif</p>
                @if($registro->observacion_recepcion)<small>{{ $registro->observacion_recepcion }}</small>@endif
            </div>
            <div>
                <span class="badge {{ $estaLista ? 'badge-success' : 'badge-muted' }}">3</span>
                <strong>Listo para recoger</strong>
                <p>@if($estaLista)Marcado como listo el {{ $fechaLista?->format('d/m/Y H:i') }} por {{ $responsableLista ?? 'Esterilización' }}.@elseif($registro->fecha_entrega)El instrumental está en proceso de esterilización.@else Se habilita después de la recepción.@endif</p>
            </div>
            <div>
                <span class="badge {{ $registro->fecha_recojo ? 'badge-success' : 'badge-muted' }}">4</span>
                <strong>Recojo confirmado</strong>
                <p>@if($registro->fecha_recojo)Confirmado el {{ $registro->fecha_recojo->format('d/m/Y') }} a las {{ $registro->hora_recojo }} por {{ $registro->recogedor?->nombre_completo }}.@else Pendiente de confirmación del estudiante.@endif</p>
            </div>
        </div>
    </div>
</div>

@if($puedeGestionar && $activo && !$registro->fecha_entrega)
<div class="card mt-16">
    <div class="card-header"><h2>Aceptar solicitud</h2></div>
    <div class="card-body">
        <p>Confirma la cantidad al momento de recibir físicamente los sobres.</p>
        <form method="POST" action="{{ route('esterilizacion.movimiento', $registro->id) }}" class="form-grid">
            @csrf
            <input type="hidden" name="accion" value="recibir">
            <div class="form-group">
                <label for="sobres-recibidos">Sobres recibidos</label>
                <input id="sobres-recibidos" class="form-control" type="number" name="sobres_recibidos" min="0" max="1000" value="{{ old('sobres_recibidos', $registro->cantidad_sobres) }}" required>
                <small>El estudiante declaró {{ $registro->cantidad_sobres }} sobres.</small>
            </div>
            <input type="hidden" name="paquetes_recibidos" value="0">
            <div class="form-group">
                <label for="observacion-recepcion">Observación opcional</label>
                <textarea id="observacion-recepcion" class="form-control" name="observacion_recepcion" maxlength="1000">{{ old('observacion_recepcion') }}</textarea>
            </div>
            <div><button class="btn btn-primary">Aceptar y recibir sobres</button></div>
        </form>
    </div>
</div>
@elseif($puedeGestionar && $activo && $registro->fecha_entrega && !$estaLista)
<div class="card mt-16">
    <div class="card-header"><h2>Finalizar proceso</h2></div>
    <div class="card-body">
        <p>Cuando el proceso real de esterilización haya terminado, presiona una sola vez para avisar al estudiante.</p>
        <form method="POST" action="{{ route('esterilizacion.lista-recojo', $registro->id) }}">
            @csrf
            <button class="btn btn-primary">Marcar listo para recoger</button>
        </form>
    </div>
</div>
@elseif($puedeGestionar && $estaLista && !$registro->fecha_recojo)
<div class="alert alert-success mt-16"><strong>Listo para recoger.</strong> El estudiante ya fue notificado; ahora debe confirmar el recojo desde su sesión.</div>
@endif

@if($puedeConfirmarRecojo && $activo && $estaLista)
<div class="card mt-16">
    <div class="card-header"><h2>Confirmar recojo</h2></div>
    <div class="card-body">
        <p>Presiona este botón únicamente cuando ya tengas tu instrumental en tus manos.</p>
        <form method="POST" action="{{ route('esterilizacion.confirmar-recojo', $registro->id) }}">
            @csrf
            <button class="btn btn-primary">Ya recogí mi instrumental</button>
        </form>
    </div>
</div>
@elseif($puedeConfirmarRecojo && !$registro->fecha_entrega)
<div class="alert alert-info mt-16">Entrega tus sobres en el área de Esterilización. El encargado aceptará la solicitud cuando los reciba.</div>
@elseif($puedeConfirmarRecojo && $registro->fecha_entrega && !$estaLista)
<div class="alert alert-info mt-16">Tu instrumental está en esterilización. Recibirás una notificación cuando esté listo.</div>
@endif
@endsection
