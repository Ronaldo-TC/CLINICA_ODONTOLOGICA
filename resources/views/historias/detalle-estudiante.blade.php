@extends('layouts.app')

@section('title', 'Mi Historia Clínica')

@section('content')
<div class="historia-page">

    {{-- ============================================
         TOOLBAR
         ============================================ --}}
    <div class="dashboard-toolbar">
        <div class="toolbar-info">
            Historia #{{ $registro->id }} · {{ $registro->paciente?->nombre_completo }}
        </div>
        <div class="toolbar-actions">
            <a class="btn btn-secondary" href="{{ route('estudiante.historias') }}">
                Mis Historias Clínicas
            </a>
        </div>
    </div>

    {{-- Feedback AJAX --}}
    <div data-estudiante-feedback role="status" aria-live="polite"></div>

    <div data-estudiante-detalle data-url="{{ route('estudiante.historia', $registro->id) }}">
        @fragment('detalle-estudiante')

        {{-- ============================================
             1. RESUMEN
             ============================================ --}}
        <section class="card">
            <header class="card-header">
                <h2>{{ $registro->paciente?->nombre_completo }}</h2>
                <span class="badge {{ $registro->autorizado ? 'is-success' : 'is-warning' }}">
                    {{ $cerrada
                        ? 'Historia cerrada'
                        : ($registro->autorizado ? 'Historia autorizada' : 'Pendiente de revisión docente') }}
                </span>
            </header>

            <div class="card-body">
                <dl class="historia-meta">
                    <div>
                        <dt>Ficha</dt>
                        <dd>#{{ $registro->admision_id }}</dd>
                    </div>
                    <div>
                        <dt>CI</dt>
                        <dd>{{ $registro->paciente?->ci ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt>Edad</dt>
                        <dd>{{ $registro->paciente?->edad ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt>Especialidad</dt>
                        <dd>{{ $registro->clinica?->especialidad ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt>Docente asignado</dt>
                        <dd><strong>{{ $registro->docente?->nombre_completo ?? 'Sin docente' }}</strong></dd>
                    </div>
                    <div class="historia-meta__wide">
                        <dt>Motivo de consulta</dt>
                        <dd>{{ $registro->admision?->motivo_consulta ?: 'Sin especificar' }}</dd>
                    </div>
                </dl>

                {{-- Accesos rápidos --}}
                <nav class="historia-quicknav" aria-label="Secciones de la historia">
                    <a class="btn btn-sm btn-secondary" href="#archivos">Documentos</a>
                    <a class="btn btn-sm btn-secondary" href="#tratamientos">Tratamientos y avances</a>
                    <a class="btn btn-sm btn-secondary" href="#radiologia">Radiología</a>
                    <a class="btn btn-sm btn-secondary" href="#pagos">Caja</a>
                    @canany(['solicitudes-insumos.ver', 'solicitudes-insumos.gestionar', 'insumos.gestionar'])
                        <a class="btn btn-sm btn-secondary" href="#insumos">Insumos</a>
                    @endcanany
                    @canany(['esterilizaciones.ver', 'esterilizaciones.gestionar'])
                        <a class="btn btn-sm btn-secondary" href="#esterilizacion">Esterilización</a>
                    @endcanany
                    @canany(['admisiones.ver', 'admisiones.gestionar'])
                        <a class="btn btn-sm btn-secondary" href="{{ route('admisiones.show', $registro->admision_id) }}">
                            Ficha de admisión y odontograma
                        </a>
                    @endcanany
                </nav>

                {{-- Guía del flujo --}}
                <ol class="historia-steps">
                    <li>Adjunta la historia y completa la documentación del paciente.</li>
                    <li>Espera la revisión de tu docente para proponer tratamientos.</li>
                    <li>Agrega tratamientos, radiología e insumos al plan; el docente puede aprobar todo en una sola revisión.</li>
                    <li>Caja cobra los tratamientos y estudios radiológicos seleccionados en un solo recibo.</li>
                    <li>Registra los avances de atención y espera su autorización docente.</li>
                    <li>Puedes solicitar insumos antes del pago; Insumos solo podrá entregarlos cuando Caja registre el pago completo.</li>
                    <li>Solicita la esterilización de forma independiente y entrega el instrumental directamente al área.</li>
                    <li>Finaliza el tratamiento; el docente confirma la culminación.</li>
                </ol>

                @if(!$registro->autorizado && !$cerrada)
                    <div class="alert alert-warning">
                        Tu docente debe revisar y autorizar esta historia antes de iniciar tratamientos. Puedes adjuntar la documentación.
                    </div>
                @endif
            </div>
        </section>

        {{-- ============================================
             2. ARCHIVOS
             ============================================ --}}
        <section class="card" id="archivos">
            <header class="card-header">
                <h2>Historia y documentos adjuntos</h2>
            </header>

            <div class="card-body">
                @forelse($registro->archivos as $archivo)
                    <div class="historia-archivo">
                        <a class="btn btn-sm btn-secondary"
                            href="{{ route('historias.archivos.descargar', ['id' => $registro->id, 'archivo' => $archivo->id]) }}"
                            target="_blank" rel="noopener">
                            Ver / descargar {{ $archivo->nombre_original }}
                        </a>
                        <span class="historia-archivo__meta">
                            {{ $archivo->created_at?->format('d/m/Y H:i') }}
                        </span>
                    </div>
                @empty
                    <p class="historia-empty">No has adjuntado documentos a esta historia.</p>
                @endforelse

                @if(!$cerrada)
                    @canany(['historias.editar', 'historias.gestionar'])
                        <form data-estudiante-form
                            action="{{ route('historias.archivos.subir', $registro->id) }}"
                            method="POST"
                            enctype="multipart/form-data"
                            class="form-grid">
                            @csrf
                            <div class="form-group">
                                <label for="archivo-historia">Adjuntar PDF, JPG o PNG (máximo 10 MB)</label>
                                <input type="file" id="archivo-historia" name="archivo"
                                    accept=".pdf,.jpg,.jpeg,.png" class="form-control" required>
                            </div>
                            <div>
                                <button class="btn btn-primary" type="submit">
                                    Subir historia / documento
                                </button>
                            </div>
                            <p data-form-error role="alert"></p>
                        </form>
                    @endcanany
                @endif
            </div>
        </section>

        {{-- ============================================
             3. TRATAMIENTOS Y AVANCES
             ============================================ --}}
        <section class="card" id="tratamientos">
            <header class="card-header">
                <h2>Tratamientos y avances</h2>
            </header>

            <div class="card-body">
                {{-- Formulario para proponer tratamiento --}}
                @if($registro->autorizado && !$cerrada)
                    @canany(['atenciones.crear', 'atenciones.gestionar'])
                        <form data-estudiante-form
                            action="{{ route('tratamientos-realizados.store') }}"
                            method="POST"
                            class="form-grid">
                            @csrf
                            <input type="hidden" name="historia_clinica_id" value="{{ $registro->id }}">

                            <div class="form-group">
                                <label for="tratamiento_id">Proponer tratamiento</label>
                                <select id="tratamiento_id" name="tratamiento_id" class="form-control" required>
                                    <option value="">Seleccione un tratamiento de esta especialidad</option>
                                    @foreach($catalogo as $tratamiento)
                                        <option value="{{ $tratamiento->id }}">
                                            {{ $tratamiento->nombre }} · {{ $tratamiento->costo }} Bs
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="pieza_dental">Pieza dental</label>
                                <input id="pieza_dental" name="pieza_dental" class="form-control" maxlength="20">
                            </div>

                            <div class="form-group">
                                <label for="observacion">Observación</label>
                                <textarea id="observacion" name="observacion" class="form-control" maxlength="2000"></textarea>
                            </div>

                            <div>
                                <button class="btn btn-primary" type="submit">
                                    Enviar propuesta al docente
                                </button>
                            </div>
                            <p data-form-error role="alert"></p>
                        </form>
                    @endcanany
                @endif

                {{-- Listado de tratamientos --}}
                @forelse($registro->tratamientosRealizados as $tratamiento)
                    <article class="tratamiento-item">
                        <header class="tratamiento-item__header">
                            <h3>#{{ $tratamiento->id }} · {{ $tratamiento->tratamiento?->nombre }}</h3>
                            <span class="badge badge-info">
                                {{ ucfirst(str_replace('_', ' ', $tratamiento->estado)) }}
                            </span>
                        </header>

                        <p class="tratamiento-item__meta">
                            Pieza {{ $tratamiento->pieza_dental ?: 'Sin especificar' }} ·
                            {{ $tratamiento->costo_cobrado }} Bs
                        </p>

                        @if(in_array($tratamiento->estado, ['pendiente', 'propuesta']))
                            <p class="tratamiento-item__hint">
                                Espera la autorización de la propuesta por tu docente. Mientras esté pendiente puedes corregirla o eliminarla.
                            </p>
                        @endif

                        @if($tratamiento->estado === 'rechazado')
                            <div class="alert alert-danger">
                                <strong>Propuesta rechazada por el docente.</strong>
                                <p>{{ $tratamiento->observacion }}</p>
                            </div>
                        @endif

                        @if($tratamiento->estado === 'cancelado')
                            <p class="tratamiento-item__hint">
                                Esta solicitud fue cancelada y se conserva en el historial.
                            </p>
                        @endif

                        @if(!$cerrada && in_array($tratamiento->estado, ['pendiente', 'propuesta', 'rechazado']))
                            @canany(['atenciones.editar', 'atenciones.gestionar'])
                                <details class="tratamiento-editar" @if($tratamiento->estado === 'rechazado') open @endif>
                                    <summary>
                                        {{ $tratamiento->estado === 'rechazado' ? 'Corregir y reenviar propuesta' : 'Editar propuesta' }}
                                    </summary>

                                    <form data-estudiante-form
                                        action="{{ route('tratamientos-realizados.update', $tratamiento->id) }}"
                                        method="POST"
                                        class="form-grid">
                                        @csrf
                                        @method('PUT')

                                        <div class="form-group">
                                            <label for="tratamiento-{{ $tratamiento->id }}">Tratamiento</label>
                                            <select id="tratamiento-{{ $tratamiento->id }}" name="tratamiento_id" class="form-control" required>
                                                @foreach($catalogo as $opcion)
                                                    <option value="{{ $opcion->id }}" @selected((int) $tratamiento->tratamiento_id === (int) $opcion->id)>
                                                        {{ $opcion->nombre }} · {{ $opcion->costo }} Bs
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="form-group">
                                            <label for="pieza-{{ $tratamiento->id }}">Pieza dental</label>
                                            <input id="pieza-{{ $tratamiento->id }}" name="pieza_dental"
                                                value="{{ $tratamiento->pieza_dental }}" class="form-control" maxlength="20">
                                        </div>

                                        <div class="form-group">
                                            <label for="observacion-{{ $tratamiento->id }}">Observación</label>
                                            <textarea id="observacion-{{ $tratamiento->id }}" name="observacion"
                                                class="form-control" maxlength="2000">{{ $tratamiento->observacion }}</textarea>
                                        </div>

                                        <div>
                                            <button class="btn btn-primary" type="submit">
                                                {{ $tratamiento->estado === 'rechazado' ? 'Corregir y reenviar' : 'Guardar cambios' }}
                                            </button>
                                        </div>
                                        <p data-form-error role="alert"></p>
                                    </form>
                                </details>

                                <form data-estudiante-form
                                    data-confirm="¿Eliminar definitivamente esta propuesta? Esta acción no se puede deshacer."
                                    action="{{ route('tratamientos-realizados.destroy', $tratamiento->id) }}"
                                    method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger" type="submit">Eliminar propuesta</button>
                                    <p data-form-error role="alert"></p>
                                </form>
                            @endcanany
                        @endif

                        @if(in_array($tratamiento->estado, ['autorizado', 'en_proceso']) && !$tratamiento->tiene_pago)
                            <p class="tratamiento-item__hint">
                                Falta un pago válido registrado por Caja antes de registrar avances.
                            </p>
                        @endif

                        @if(!$cerrada && $tratamiento->tiene_pago && in_array($tratamiento->estado, ['autorizado', 'en_proceso']))
                            @canany(['historias.editar', 'historias.gestionar'])
                                <form data-estudiante-form
                                    action="{{ route('sesiones-atencion.store', $tratamiento->id) }}"
                                    method="POST"
                                    class="form-grid">
                                    @csrf

                                    <div class="form-group">
                                        <label for="fecha-{{ $tratamiento->id }}">Fecha de atención</label>
                                        <input id="fecha-{{ $tratamiento->id }}" name="fecha" type="date"
                                            class="form-control" value="{{ today()->toDateString() }}"
                                            max="{{ today()->toDateString() }}" required>
                                    </div>

                                    <div class="form-group">
                                        <label for="avance-{{ $tratamiento->id }}">Avance realizado</label>
                                        <textarea id="avance-{{ $tratamiento->id }}" name="descripcion"
                                            class="form-control" required maxlength="5000"></textarea>
                                    </div>

                                    <div>
                                        <button class="btn btn-primary" type="submit">Registrar avance</button>
                                    </div>
                                    <p data-form-error role="alert"></p>
                                </form>
                            @endcanany
                        @endif

                        {{-- Sesiones de atención --}}
                        @foreach($tratamiento->sesionesAtencion as $sesion)
                            <div class="sesion-item">
                                <strong>Avance #{{ $sesion->id }} · {{ $sesion->fecha?->format('d/m/Y') }}</strong>
                                <p>{{ $sesion->descripcion }}</p>
                                <span class="badge {{ $sesion->autorizado ? 'is-success' : 'is-warning' }}">
                                    {{ $sesion->autorizado ? 'Autorizado por el docente' : 'Pendiente de revisión docente' }}
                                </span>

                                @if($sesion->observacion_docente)
                                    <p class="sesion-item__obs">Observación docente: {{ $sesion->observacion_docente }}</p>
                                @endif

                                @if(!$cerrada && $sesion->autorizado && in_array($tratamiento->estado, ['autorizado', 'en_proceso']))
                                    @canany(['solicitudes-insumos.crear', 'solicitudes-insumos.gestionar', 'insumos.gestionar'])
                                        <button type="button" class="btn btn-sm btn-primary"
                                            data-solicitar-insumos
                                            data-clinica="{{ $registro->clinica_id }}"
                                            data-tratamiento="{{ $tratamiento->id }}"
                                            data-sesion="{{ $sesion->id }}"
                                            data-nombre="{{ $tratamiento->tratamiento?->nombre }}"
                                            data-pieza="{{ $tratamiento->pieza_dental }}">
                                            Solicitar insumos para este avance
                                        </button>
                                    @endcanany
                                @endif
                            </div>
                        @endforeach

                        @if(!$cerrada && $tratamiento->estado === 'en_proceso')
                            @canany(['atenciones.editar', 'atenciones.gestionar'])
                                <form data-estudiante-form
                                    action="{{ route('tratamientos-realizados.finalizar', $tratamiento->id) }}"
                                    method="POST">
                                    @csrf
                                    <button class="btn btn-secondary" type="submit">Finalizar tratamiento</button>
                                    <p data-form-error role="alert"></p>
                                </form>
                            @endcanany
                        @endif

                        @if($tratamiento->estado === 'finalizado')
                            <p class="tratamiento-item__hint">
                                Finalizado por el estudiante. Pendiente de confirmación de culminación por el docente.
                            </p>
                        @endif
                    </article>
                @empty
                    <p class="historia-empty">Este paciente todavía no tiene tratamientos propuestos.</p>
                @endforelse
            </div>
        </section>

        {{-- ============================================
             4. RADIOLOGÍA
             ============================================ --}}
        @canany(['radiologias.ver', 'radiologias.crear', 'radiologias.gestionar'])
            <section class="card" id="radiologia">
                <header class="card-header">
                    <h2>Estudios radiológicos</h2>
                </header>

                <div class="card-body">
                    <p>Agrega el estudio que necesita el paciente. Tu docente lo revisará junto con los tratamientos e insumos del plan clínico.</p>

                    @if($registro->autorizado && !$cerrada)
                        <form data-estudiante-form
                            action="{{ route('historias.solicitudes-radiologicas.store', $registro) }}"
                            method="POST"
                            class="form-grid">
                            @csrf
                            <div class="form-group form-group--full">
                                <label for="radiologia-descripcion">Estudio y motivo</label>
                                <input id="radiologia-descripcion" class="form-control" name="descripcion"
                                    maxlength="150" required
                                    placeholder="Ej.: Radiografía periapical de la pieza 16">
                            </div>
                            <div>
                                <button class="btn btn-primary" type="submit">Agregar estudio al plan</button>
                            </div>
                            <p data-form-error role="alert"></p>
                        </form>
                    @endif
                </div>

                @forelse($solicitudesRadiologicas as $solicitudRadiologica)
                    @php($pagoRadiologico = $solicitudRadiologica->resumenPago())
                    <div class="card-body radiologia-item">
                        <h3>#{{ $solicitudRadiologica->id }} · {{ $solicitudRadiologica->descripcion }}</h3>

                        <p>
                            <span class="badge badge-info">{{ ucfirst($solicitudRadiologica->estado) }}</span>
                            @if($solicitudRadiologica->costo_autorizado !== null)
                                · Costo Bs {{ number_format($pagoRadiologico['autorizado'], 2) }}
                                · Pagado Bs {{ number_format($pagoRadiologico['pagado'], 2) }}
                                · Saldo Bs {{ number_format($pagoRadiologico['saldo'], 2) }}
                            @else
                                · Pendiente de costo y aprobación docente
                            @endif
                        </p>

                        @if($solicitudRadiologica->observacion)
                            <p class="alert alert-warning">Observación docente: {{ $solicitudRadiologica->observacion }}</p>
                        @endif

                        @if($solicitudRadiologica->estado === 'observada' && !$cerrada)
                            <form data-estudiante-form
                                action="{{ route('solicitudes-radiologicas.reenviar', $solicitudRadiologica) }}"
                                method="POST"
                                class="form-grid">
                                @csrf
                                <div class="form-group">
                                    <label for="radiologia-{{ $solicitudRadiologica->id }}">Corregir solicitud</label>
                                    <input id="radiologia-{{ $solicitudRadiologica->id }}" class="form-control"
                                        name="descripcion" maxlength="150" required
                                        value="{{ $solicitudRadiologica->descripcion }}">
                                </div>
                                <div>
                                    <button class="btn btn-primary" type="submit">Corregir y reenviar</button>
                                </div>
                                <p data-form-error role="alert"></p>
                            </form>
                        @endif

                        @if($solicitudRadiologica->estudio)
                            <a class="btn btn-sm btn-secondary"
                                href="{{ route('radiologia.visor', $solicitudRadiologica->estudio) }}">
                                Ver resultado radiológico
                            </a>
                        @endif
                    </div>
                @empty
                    <div class="card-body">
                        <p class="historia-empty">No hay estudios radiológicos solicitados para esta historia.</p>
                    </div>
                @endforelse
            </section>
        @endcanany

        {{-- ============================================
             5. PAGOS
             ============================================ --}}
        <section class="card" id="pagos">
            <header class="card-header">
                <h2>Caja · Pagos de los tratamientos</h2>
            </header>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Recibo</th>
                            <th scope="col">Descripción</th>
                            <th scope="col">Costo total</th>
                            <th scope="col">Cancelado</th>
                            <th scope="col">Saldo</th>
                            <th scope="col">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pagos as $pago)
                            <tr>
                                <td>{{ $pago->recibo ?: 'Sin recibo' }}</td>
                                <td>{{ $pago->descripcion }}</td>
                                <td>{{ $pago->costo_total }} Bs</td>
                                <td>{{ $pago->cancelado }} Bs</td>
                                <td>{{ number_format($pago->saldo, 2) }} Bs</td>
                                <td>{{ ucfirst($pago->estado_pago) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">No hay pagos registrados para los tratamientos de esta historia.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- ============================================
             6. INSUMOS
             ============================================ --}}
        @canany(['solicitudes-insumos.ver', 'solicitudes-insumos.gestionar', 'insumos.gestionar'])
            <section class="card" id="insumos">
                <header class="card-header">
                    <h2>Insumos de este paciente</h2>
                </header>

                <div class="card-body">
                    <p>
                        Selecciona un tratamiento que ya propusiste y agrega los insumos necesarios.
                        No necesitas pagar para solicitarlos: el docente los autoriza con el plan y el
                        encargado puede revisarlos, pero la entrega se habilita únicamente después del
                        pago completo en Caja.
                    </p>

                    @if(!$cerrada)
                        @canany(['solicitudes-insumos.crear', 'solicitudes-insumos.gestionar', 'insumos.gestionar'])
                            <button class="btn btn-primary" type="button"
                                data-solicitar-designado
                                data-historia="{{ $registro->id }}">
                                Solicitar insumos por tratamiento
                            </button>
                        @endcanany
                    @endif
                </div>

                @forelse($solicitudes as $solicitud)
                    <div class="card-body insumo-item">
                        <h3>
                            Solicitud #{{ $solicitud->id }} ·
                            {{ $solicitud->tratamiento?->nombre ?? $solicitud->tratamientoRealizado?->tratamiento?->nombre }}
                            @if($solicitud->sesion_atencion_id)
                                · Avance #{{ $solicitud->sesion_atencion_id }}
                            @endif
                        </h3>

                        <p>
                            <span class="badge badge-info">{{ ucfirst($solicitud->estado) }}</span>
                            @if($solicitud->motivo_rechazo)
                                {{ $solicitud->motivo_rechazo }}
                            @endif
                        </p>

                        @if(!$cerrada)
                            @canany(['solicitudes-insumos.crear', 'solicitudes-insumos.gestionar', 'insumos.gestionar'])
                                <button class="btn btn-sm btn-primary" type="button"
                                    data-solicitar-designado
                                    data-historia="{{ $registro->id }}"
                                    data-tratamiento="{{ $solicitud->tratamiento_id }}">
                                    Solicitar nuevamente
                                </button>
                            @endcanany
                        @endif

                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th scope="col">Insumo</th>
                                        <th scope="col">Solicitado</th>
                                        <th scope="col">Entregado</th>
                                        <th scope="col">Utilizado</th>
                                        <th scope="col">Disponible para usar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($solicitud->detalles as $detalle)
                                        <tr>
                                            <td>{{ $detalle->insumo?->nombre }}</td>
                                            <td>{{ $detalle->cantidad_solicitada }}</td>
                                            <td>{{ $detalle->cantidad_entregada }}</td>
                                            <td>{{ $detalle->consumos->sum('cantidad_usada') }}</td>
                                            <td>{{ number_format((float) $detalle->cantidad_entregada - $detalle->consumos->sum('cantidad_usada'), 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if(!$cerrada && $solicitud->sesion_atencion_id && in_array($solicitud->estado, ['parcial', 'entregado']))
                            @canany(['solicitudes-insumos.consumir', 'solicitudes-insumos.gestionar', 'insumos.gestionar'])
                                <form data-estudiante-form data-consumo
                                    action="{{ route('solicitudes-insumos.consumir', $solicitud->id) }}"
                                    method="POST"
                                    class="form-grid">
                                    @csrf

                                    @foreach($solicitud->detalles as $detalle)
                                        <div class="form-group">
                                            <label for="consumo-{{ $detalle->id }}">
                                                Utilizado: {{ $detalle->insumo?->nombre }}
                                            </label>
                                            <input id="consumo-{{ $detalle->id }}"
                                                data-detalle="{{ $detalle->id }}"
                                                type="number" class="form-control"
                                                min="0" step="0.01"
                                                max="{{ (float) $detalle->cantidad_entregada - $detalle->consumos->sum('cantidad_usada') }}"
                                                value="0">
                                        </div>
                                    @endforeach

                                    <div>
                                        <button class="btn btn-primary" type="submit">
                                            Guardar cantidades utilizadas
                                        </button>
                                    </div>
                                    <p data-form-error role="alert"></p>
                                </form>
                            @endcanany
                        @endif
                    </div>
                @empty
                    <div class="card-body">
                        <p class="historia-empty">Este paciente todavía no tiene solicitudes de insumos.</p>
                    </div>
                @endforelse
            </section>
        @endcanany

        {{-- ============================================
             7. ESTERILIZACIÓN
             ============================================ --}}
        @canany(['esterilizaciones.ver', 'esterilizaciones.gestionar'])
            <section class="card" id="esterilizacion">
                <header class="card-header">
                    <h2>Esterilización</h2>
                </header>

                <div class="card-body">
                    <p>
                        La solicitud de esterilización es independiente del paciente y no necesita
                        autorización docente. El servicio registra recepción, procesamiento y entrega.
                    </p>

                    @canany(['esterilizaciones.crear', 'esterilizaciones.gestionar'])
                        <a class="btn btn-primary" href="{{ route('esterilizacion.index') }}">
                            Ir a mis solicitudes de esterilización
                        </a>
                    @endcanany
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">Material</th>
                                <th scope="col">Asociación</th>
                                <th scope="col">Estado</th>
                                <th scope="col">Recepción</th>
                                <th scope="col">Recojo</th>
                                <th scope="col">Control</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($esterilizaciones as $control)
                                <tr>
                                    <td>{{ $control->id }}</td>
                                    <td>
                                        {{ $control->sobres_recibidos ?? 'Pendiente' }} sobres ·
                                        {{ $control->paquetes_recibidos ?? 'Pendiente' }} paquetes
                                        <br>{{ $control->descripcion }}
                                    </td>
                                    <td>
                                        {{ $control->remision_id
                                            ? 'Registro histórico del paciente'
                                            : 'Solicitud independiente' }}
                                    </td>
                                    <td>{{ $control->estado_proceso }}</td>
                                    <td>
                                        {{ $control->fecha_entrega?->format('d/m/Y') ?? 'Pendiente' }}
                                        {{ $control->hora_entrega }}
                                    </td>
                                    <td>
                                        {{ $control->fecha_recojo?->format('d/m/Y') ?? 'Pendiente' }}
                                        {{ $control->hora_recojo }}
                                    </td>
                                    <td>
                                        <a class="btn btn-sm btn-secondary"
                                            href="{{ route('esterilizacion.control', $control->id) }}">
                                            Ver ficha
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7">No hay controles de esterilización registrados.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endcanany

        @endfragment
    </div>
</div>

{{-- ============================================
     MODALES
     ============================================ --}}
@canany(['solicitudes-insumos.crear', 'solicitudes-insumos.gestionar', 'insumos.gestionar'])
    @include('solicitudes-insumos.partials.modal', ['historiaOrigenId' => $registro->id])
    @include('solicitudes-insumos.partials.modal-designado')
@endcanany
@endsection

@push('scripts')
<script src="{{ asset('js/estudiante-pacientes.js') }}" defer></script>
@endpush