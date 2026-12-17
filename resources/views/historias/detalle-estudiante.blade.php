@extends('layouts.app')

@section('title', 'Mi Historia Clínica')

@push('styles')
<style>
    /* Variables locales para consistencia (asumiendo que ya tienes las globales) */
    .historia-page {
        display: flex;
        flex-direction: column;
        gap: 24px;
    }

    /* Metadatos en Grid */
    .historia-meta {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
        margin: 0;
        padding: 20px;
        background: var(--surface-soft, #f8fafc);
        border-radius: 12px;
        border: 1px solid var(--line, #e2e8f0);
    }
    .historia-meta > div {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .historia-meta dt {
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--muted, #64748b);
        font-weight: 600;
    }
    .historia-meta dd {
        margin: 0;
        font-size: 15px;
        color: var(--ink, #0f172a);
        font-weight: 500;
    }
    .historia-meta__wide {
        grid-column: 1 / -1;
    }

    /* Navegación rápida */
    .historia-quicknav {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 20px;
    }

    /* Guía de flujo */
    .historia-steps {
        margin: 24px 0 0;
        padding: 16px 16px 16px 40px;
        background: color-mix(in srgb, var(--primary, #0284c7) 5%, transparent);
        border-left: 4px solid var(--primary, #0284c7);
        border-radius: 0 8px 8px 0;
        color: var(--ink, #0f172a);
        font-size: 14px;
        line-height: 1.6;
    }
    .historia-steps li {
        margin-bottom: 8px;
    }
    .historia-steps li:last-child {
        margin-bottom: 0;
    }

    /* Archivos */
    .historia-archivo {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px;
        border-bottom: 1px solid var(--line, #e2e8f0);
    }
    .historia-archivo:last-child {
        border-bottom: none;
    }
    .historia-archivo__meta {
        font-size: 13px;
        color: var(--muted, #64748b);
    }

    /* Formularios en grid */
    .form-grid {
        display: grid;
        gap: 16px;
    }
    @media (min-width: 768px) {
        .form-grid--inline {
            grid-template-columns: 1fr 1fr auto;
            align-items: end;
        }
        .form-grid--inline .form-group--full {
            grid-column: 1 / -1;
        }
    }

    /* Tratamientos */
    .tratamiento-item {
        padding: 20px;
        margin-bottom: 16px;
        border: 1px solid var(--line, #e2e8f0);
        border-radius: 12px;
        background: var(--surface, #ffffff);
    }
    .tratamiento-item:last-child {
        margin-bottom: 0;
    }
    .tratamiento-item__header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 12px;
        padding-bottom: 12px;
        border-bottom: 1px dashed var(--line, #e2e8f0);
    }
    .tratamiento-item__header h3 {
        margin: 0;
        font-size: 16px;
        color: var(--ink, #0f172a);
    }
    .tratamiento-item__meta {
        font-size: 14px;
        color: var(--muted, #64748b);
        margin-bottom: 12px;
    }
    .tratamiento-item__hint {
        padding: 10px 14px;
        background: #fefce8;
        border-radius: 8px;
        color: #854d0e;
        font-size: 13px;
        margin-bottom: 12px;
    }

    /* Edición de tratamientos */
    .tratamiento-editar {
        margin: 16px 0;
        padding: 16px;
        background: var(--surface-soft, #f8fafc);
        border-radius: 8px;
        border: 1px solid var(--line, #e2e8f0);
    }
    .tratamiento-editar summary {
        cursor: pointer;
        font-weight: 600;
        color: var(--primary, #0284c7);
        margin-bottom: 12px;
    }
    .acciones-grupo {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 16px;
    }

    /* Sesiones */
    .sesion-item {
        margin-top: 16px;
        padding: 16px;
        background: var(--surface-soft, #f8fafc);
        border-left: 3px solid var(--primary, #0284c7);
        border-radius: 0 8px 8px 0;
    }
    .sesion-item p {
        margin: 8px 0;
        font-size: 14px;
        line-height: 1.5;
    }
    .sesion-item__obs {
        font-size: 13px;
        color: #b91c1c;
        background: #fef2f2;
        padding: 8px;
        border-radius: 6px;
    }

    /* Tablas */
    .table-responsive {
        overflow-x: auto;
        border-radius: 8px;
        border: 1px solid var(--line, #e2e8f0);
        margin-top: 16px;
    }
    .table-responsive table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
    }
    .table-responsive th {
        background: var(--surface-soft, #f8fafc);
        text-align: left;
        padding: 12px 16px;
        font-weight: 600;
        color: var(--muted, #64748b);
        border-bottom: 1px solid var(--line, #e2e8f0);
    }
    .table-responsive td {
        padding: 12px 16px;
        border-bottom: 1px solid var(--line, #e2e8f0);
        vertical-align: middle;
    }
    .table-responsive tr:last-child td {
        border-bottom: none;
    }
    .table-responsive tr:hover {
        background: color-mix(in srgb, var(--primary, #0284c7) 3%, transparent);
    }

    /* Utilidades */
    .historia-empty {
        color: var(--muted, #64748b);
        font-style: italic;
        padding: 16px 0;
        text-align: center;
    }
    .badge {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    .badge.is-success { background: #dcfce7; color: #166534; }
    .badge.is-warning { background: #fef9c3; color: #854d0e; }
    .badge.badge-info { background: #e0f2fe; color: #075985; }

    /* Radiología e Insumos */
    .radiologia-item, .insumo-item {
        border-bottom: 1px solid var(--line, #e2e8f0);
    }
    .radiologia-item:last-child, .insumo-item:last-child {
        border-bottom: none;
    }
    .radiologia-item h3, .insumo-item h3 {
        margin: 0 0 12px;
        font-size: 16px;
        overflow-wrap: anywhere;
    }

    .historia-page,
    .historia-page > *,
    .historia-page .card,
    .historia-page .card-body,
    .historia-page .form-grid,
    .historia-page .form-group {
        min-width: 0;
        max-width: 100%;
    }

    .historia-page .card-header h2,
    .historia-page .historia-meta dd,
    .historia-page .tratamiento-item,
    .historia-page .radiologia-item,
    .historia-page .insumo-item {
        overflow-wrap: anywhere;
    }

    .historia-page .historia-quicknav .btn,
    .historia-page .historia-archivo .btn {
        white-space: normal;
        text-align: left;
    }

    .historia-page .table-responsive {
        max-width: 100%;
        -webkit-overflow-scrolling: touch;
    }

    @media (max-width: 767px) {
        .historia-meta {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            padding: 14px;
        }

        .historia-meta dd {
            font-size: 14px;
        }

        .historia-quicknav {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .historia-quicknav .btn {
            width: 100%;
            min-height: 38px;
        }

        .historia-archivo {
            align-items: stretch;
            flex-direction: column;
            gap: 9px;
        }

        .historia-archivo .btn {
            width: 100%;
        }

        .historia-page .form-grid--inline {
            grid-template-columns: minmax(0, 1fr) !important;
            align-items: stretch;
        }

        .historia-page .form-grid--inline > * {
            grid-column: auto !important;
        }

        .historia-page .form-grid--inline > [style*="grid-column"] {
            grid-column: 1 / -1 !important;
        }

        .historia-page .form-grid--inline .btn {
            width: 100%;
        }

        .historia-page .acciones-grupo {
            align-items: stretch;
            flex-direction: column;
        }

        .historia-page .acciones-grupo form,
        .historia-page .acciones-grupo .btn {
            width: 100%;
        }

        .tratamiento-item,
        .tratamiento-editar {
            padding: 14px;
        }

        .tratamiento-item__header {
            align-items: flex-start;
        }

        .tratamiento-item__meta {
            line-height: 1.7;
        }

        .historia-page .table-responsive table {
            min-width: 560px;
        }
    }

    @media (max-width: 420px) {
        .historia-meta,
        .historia-quicknav {
            grid-template-columns: minmax(0, 1fr);
        }

        .historia-steps {
            padding-left: 30px;
        }
    }
</style>
@endpush

@section('content')
<div class="historia-page">

    {{-- ============================================
         TOOLBAR
         ============================================ --}}
    <div class="dashboard-toolbar">
        <div class="toolbar-info">
            <strong>Historia #{{ $registro->id }}</strong> · {{ $registro->paciente?->nombre_completo }}
        </div>
        <div class="toolbar-actions">
            <a class="btn btn-secondary" href="{{ route('estudiante.historias') }}">
                &larr; Mis Historias Clínicas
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
            <header class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                <h2 style="margin: 0;">{{ $registro->paciente?->nombre_completo }}</h2>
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
                        <a class="btn btn-sm btn-secondary" href="{{ route('admisiones.show', ['admision' => $registro->admision_id, 'origen' => 'historias']) }}">
                            Ficha de admisión y odontograma
                        </a>
                    @endcanany
                </nav>

                {{-- Guía del flujo --}}
                <ol class="historia-steps">
                    <li>Adjunta la historia y completa la documentación del paciente.</li>
                    <li>Registra el primer avance de la historia y espera su aprobación docente.</li>
                    <li>Con un avance aprobado, agrega tratamientos, radiología e insumos al plan.</li>
                    <li>Caja cobra los tratamientos y estudios radiológicos seleccionados en un solo recibo.</li>
                    <li>Continúa registrando avances de la historia durante la atención.</li>
                    <li>Puedes solicitar insumos antes del pago; Insumos solo podrá entregarlos cuando Caja registre el pago completo.</li>
                    <li>Solicita la esterilización desde la historia del paciente y entrega el instrumental directamente al área.</li>
                    <li>Finaliza el tratamiento; el docente confirma la culminación.</li>
                </ol>

                @if(!$registro->autorizado && !$cerrada)
                    <div class="alert alert-warning" style="margin-top: 24px; padding: 16px; border-radius: 8px;">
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
                            href="{{ route('historias.archivos.descargar', ['id' => $registro->id, 'archivo' => $archivo->id]) }}">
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
                        <div style="margin-top: 24px; padding-top: 24px; border-top: 1px solid var(--line);">
                            <form data-estudiante-form
                                action="{{ route('historias.archivos.subir', $registro->id) }}"
                                method="POST"
                                enctype="multipart/form-data"
                                class="form-grid form-grid--inline">
                                @csrf
                                <div class="form-group">
                                    <label for="archivo-historia">Adjuntar PDF, JPG o PNG (máximo 10 MB)</label>
                                    <input type="file" id="archivo-historia" name="archivo"
                                        accept=".pdf,.jpg,.jpeg,.png" class="form-control" required>
                                </div>
                                <div>
                                    <button class="btn btn-primary" type="submit">
                                        Subir documento
                                    </button>
                                </div>
                                <p data-form-error role="alert" style="grid-column: 1/-1; margin: 0; color: #b91c1c; font-size: 13px;"></p>
                            </form>
                        </div>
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
                @include('tratamientos-realizados.partials.avances', [
                    'registro' => $registro,
                    'historiaAtencion' => $registro,
                    'cerrada' => $cerrada,
                    'esEstudiante' => true,
                    'puedeAutorizarAvances' => false,
                    'scopeKey' => 'estudiante-'.$registro->id,
                ])

                @php($avancesDisponiblesParaTratamiento = $avancesDisponiblesParaTratamiento ?? collect())

                {{-- Formulario para proponer tratamiento --}}
                @if($registro->autorizado && !$cerrada && $avancesDisponiblesParaTratamiento->isNotEmpty())
                    @canany(['atenciones.crear', 'atenciones.gestionar'])
                        <div style="margin-bottom: 32px; padding: 20px; background: var(--surface-soft); border-radius: 12px; border: 1px solid var(--line);">
                            <h3 style="margin-top: 0; margin-bottom: 16px; font-size: 16px;">Proponer nuevo tratamiento</h3>
                            <form data-estudiante-form
                                action="{{ route('tratamientos-realizados.store') }}"
                                method="POST"
                                class="form-grid form-grid--inline">
                                @csrf
                                <input type="hidden" name="historia_clinica_id" value="{{ $registro->id }}">

                                <div class="form-group">
                                    <label for="avance_tratamiento_id">Avance autorizado</label>
                                    <select id="avance_tratamiento_id" name="sesion_atencion_id" class="form-control" required>
                                        <option value="">Seleccione el avance que respalda este tratamiento</option>
                                        @foreach($avancesDisponiblesParaTratamiento as $avance)
                                            <option value="{{ $avance->id }}">Avance #{{ $avance->id }} &middot; {{ $avance->fecha?->format('d/m/Y') }} &middot; {{ \Illuminate\Support\Str::limit($avance->diagnostico, 70) }}</option>
                                        @endforeach
                                    </select>
                                    <small class="form-hint">Este avance no podr&aacute; volver a utilizarse en otro tratamiento.</small>
                                </div>

                                <div class="form-group">
                                    <label for="tratamiento_id">Tratamiento</label>
                                    <select id="tratamiento_id" name="tratamiento_id" class="form-control" required>
                                        <option value="">Seleccione un tratamiento</option>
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

                                <div class="form-group form-group--full">
                                    <label for="observacion">Observación</label>
                                    <textarea id="observacion" name="observacion" class="form-control" maxlength="2000" rows="2"></textarea>
                                </div>

                                <div style="grid-column: 1/-1;">
                                    <button class="btn btn-primary" type="submit">
                                        Enviar propuesta al docente
                                    </button>
                                </div>
                                <p data-form-error role="alert" style="grid-column: 1/-1; color: #b91c1c; font-size: 13px; margin: 0;"></p>
                            </form>
                        </div>
                    @endcanany
                @elseif($registro->autorizado && !$cerrada)
                    <div class="alert alert-info">
                        @if($registro->tieneAvanceAutorizado())
                            Cada avance autorizado ya est&aacute; asociado a un tratamiento. Registra y espera la aprobaci&oacute;n de un nuevo avance antes de proponer otro tratamiento.
                        @else
                            Registra un avance de la historia y espera la aprobaci&oacute;n docente antes de proponer un tratamiento.
                        @endif
                    </div>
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
                            <strong>Pieza:</strong> {{ $tratamiento->pieza_dental ?: 'Sin especificar' }} &nbsp;|&nbsp;
                            <strong>Costo:</strong> {{ $tratamiento->costo_cobrado }} Bs
                        </p>

                        @if(in_array($tratamiento->estado, ['pendiente', 'propuesta']))
                            <p class="tratamiento-item__hint">
                                Espera la autorización de la propuesta por tu docente. Mientras esté pendiente puedes corregirla o eliminarla.
                            </p>
                        @endif

                        @if($tratamiento->estado === 'rechazado')
                            <div class="alert alert-danger" style="margin-bottom: 16px;">
                                <strong>Propuesta rechazada por el docente.</strong>
                                <p style="margin: 8px 0 0;">{{ $tratamiento->observacion }}</p>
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
                                        class="form-grid form-grid--inline" style="margin-top: 16px;">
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

                                        <div class="form-group form-group--full">
                                            <label for="observacion-{{ $tratamiento->id }}">Observación</label>
                                            <textarea id="observacion-{{ $tratamiento->id }}" name="observacion"
                                                class="form-control" maxlength="2000" rows="2">{{ $tratamiento->observacion }}</textarea>
                                        </div>

                                        <div style="grid-column: 1/-1; display: flex; gap: 12px;">
                                            <button class="btn btn-primary" type="submit">
                                                {{ $tratamiento->estado === 'rechazado' ? 'Corregir y reenviar' : 'Guardar cambios' }}
                                            </button>
                                        </div>
                                        <p data-form-error role="alert" style="grid-column: 1/-1; color: #b91c1c; font-size: 13px; margin: 0;"></p>
                                    </form>
                                </details>

                                <div class="acciones-grupo">
                                    <form data-estudiante-form
                                        data-confirm="¿Eliminar definitivamente esta propuesta? Esta acción no se puede deshacer."
                                        action="{{ route('tratamientos-realizados.destroy', $tratamiento->id) }}"
                                        method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger" type="submit">Eliminar propuesta</button>
                                        <p data-form-error role="alert"></p>
                                    </form>
                                </div>
                            @endcanany
                        @endif

                        @if(!$cerrada && $tratamiento->estado === 'en_proceso')
                            @canany(['atenciones.editar', 'atenciones.gestionar'])
                                <div class="acciones-grupo" style="margin-top: 20px; border-top: 1px solid var(--line); padding-top: 16px;">
                                    <form data-estudiante-form
                                        action="{{ route('tratamientos-realizados.finalizar', $tratamiento->id) }}"
                                        method="POST">
                                        @csrf
                                        <button class="btn btn-secondary" type="submit">Finalizar tratamiento</button>
                                        <p data-form-error role="alert"></p>
                                    </form>
                                </div>
                            @endcanany
                        @endif

                        @if($tratamiento->estado === 'finalizado')
                            <p class="tratamiento-item__hint" style="background: #f0fdf4; color: #166534; margin-top: 16px;">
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
        <section class="card" id="radiologia">
            <header class="card-header">
                <h2>Estudios radiológicos</h2>
            </header>

            <div class="card-body">
                <p style="color: var(--muted); font-size: 14px; margin-bottom: 20px;">
                    Agrega el estudio que necesita el paciente. Tu docente lo revisará junto con los tratamientos e insumos del plan clínico.
                </p>

                @if($registro->autorizado && !$cerrada && $registro->tieneAvanceAutorizado())
                    <form data-estudiante-form
                        action="{{ route('historias.solicitudes-radiologicas.store', $registro) }}"
                        method="POST"
                        class="form-grid form-grid--inline" style="margin-bottom: 32px; background: var(--surface-soft); padding: 16px; border-radius: 8px;">
                        @csrf
                        <div class="form-group form-group--full">
                            <label for="radiologia-descripcion">Estudio y motivo</label>
                            <input id="radiologia-descripcion" class="form-control" name="descripcion"
                                maxlength="150" required
                                placeholder="Ej.: Radiografía periapical de la pieza 16">
                        </div>
                        <div style="grid-column: 1/-1;">
                            <button class="btn btn-primary" type="submit">Agregar estudio al plan</button>
                        </div>
                        <p data-form-error role="alert" style="grid-column: 1/-1; color: #b91c1c; font-size: 13px; margin: 0;"></p>
                    </form>
                @elseif($registro->autorizado && !$cerrada)
                    <div class="alert alert-warning">El docente debe aprobar al menos un avance de la historia antes de solicitar un estudio radiol&oacute;gico.</div>
                @endif
            </div>

            @forelse($solicitudesRadiologicas as $solicitudRadiologica)
                @php($pagoRadiologico = $solicitudRadiologica->resumenPago())
                <div class="card-body radiologia-item">
                    <h3>#{{ $solicitudRadiologica->id }} · {{ $solicitudRadiologica->descripcion }}</h3>

                    <p style="font-size: 14px;">
                        <span class="badge badge-info">{{ ucfirst($solicitudRadiologica->estado) }}</span>
                        @if($solicitudRadiologica->costo_autorizado !== null)
                            <span style="margin-left: 8px; color: var(--muted);">
                                Costo: <strong>Bs {{ number_format($pagoRadiologico['autorizado'], 2) }}</strong> ·
                                Pagado: <strong>Bs {{ number_format($pagoRadiologico['pagado'], 2) }}</strong> ·
                                Saldo: <strong>Bs {{ number_format($pagoRadiologico['saldo'], 2) }}</strong>
                            </span>
                        @else
                            <span style="margin-left: 8px; color: var(--muted);">Pendiente de costo y aprobación docente</span>
                        @endif
                    </p>

                    @if($solicitudRadiologica->observacion)
                        <p class="alert alert-warning" style="margin: 12px 0; padding: 12px; border-radius: 6px; font-size: 14px;">
                            <strong>Observación docente:</strong> {{ $solicitudRadiologica->observacion }}
                        </p>
                    @endif

                    @if($solicitudRadiologica->estado === 'observada' && !$cerrada)
                        <form data-estudiante-form
                            action="{{ route('solicitudes-radiologicas.reenviar', $solicitudRadiologica) }}"
                            method="POST"
                            class="form-grid form-grid--inline" style="margin-top: 16px;">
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
                            <p data-form-error role="alert" style="grid-column: 1/-1; color: #b91c1c; font-size: 13px; margin: 0;"></p>
                        </form>
                    @endif

                    @if($solicitudRadiologica->estudio)
                        <div style="margin-top: 16px;">
                            <a class="btn btn-sm btn-secondary"
                                href="{{ route('radiologia.visor', $solicitudRadiologica->estudio) }}">
                                Ver resultado radiológico
                            </a>
                        </div>
                    @endif
                </div>
            @empty
                <div class="card-body">
                    <p class="historia-empty">No hay estudios radiológicos solicitados para esta historia.</p>
                </div>
            @endforelse
        </section>

        {{-- ============================================
             5. PAGOS
             ============================================ --}}
        <section class="card" id="pagos">
            <header class="card-header">
                <h2>Caja · Pagos de los tratamientos</h2>
            </header>

            <div class="card-body">
                <div class="table-responsive">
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
                                    <td><strong>{{ $pago->recibo ?: 'Sin recibo' }}</strong></td>
                                    <td>{{ $pago->descripcion }}</td>
                                    <td>{{ $pago->costo_total }} Bs</td>
                                    <td>{{ $pago->cancelado }} Bs</td>
                                    <td>{{ number_format($pago->saldo, 2) }} Bs</td>
                                    <td>
                                        <span class="badge {{ $pago->estado_pago === 'pagado' ? 'is-success' : 'is-warning' }}">
                                            {{ ucfirst($pago->estado_pago) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="text-align: center; color: var(--muted);">No hay pagos registrados para los tratamientos de esta historia.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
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

                <div class="card-body" style="background: var(--surface-soft); border-bottom: 1px solid var(--line);">
                    <p style="font-size: 14px; margin-bottom: 16px; line-height: 1.6;">
                        Selecciona un tratamiento que ya propusiste y agrega los insumos necesarios.
                        No necesitas pagar para solicitarlos: el docente los autoriza con el plan y el
                        encargado puede revisarlos, pero <strong>la entrega se habilita únicamente después del pago completo en Caja</strong>.
                    </p>

                    @if(!$cerrada && $registro->tieneAvanceAutorizado())
                        @canany(['solicitudes-insumos.crear', 'solicitudes-insumos.gestionar', 'insumos.gestionar'])
                            <button class="btn btn-primary" type="button"
                                data-solicitar-designado
                                data-historia="{{ $registro->id }}">
                                + Solicitar insumos por tratamiento
                            </button>
                        @endcanany
                    @elseif(!$cerrada)
                        <div class="alert alert-warning">El docente debe aprobar al menos un avance de la historia antes de solicitar insumos.</div>
                    @endif
                </div>

                @forelse($solicitudes as $solicitud)
                    <div class="card-body insumo-item">
                        <h3>
                            Solicitud #{{ $solicitud->id }} ·
                            {{ $solicitud->tratamiento?->nombre ?? $solicitud->tratamientoRealizado?->tratamiento?->nombre }}
                            @if($solicitud->sesion_atencion_id)
                                <span style="color: var(--muted); font-weight: normal; font-size: 14px;">· Avance #{{ $solicitud->sesion_atencion_id }}</span>
                            @endif
                        </h3>

                        <p style="margin-bottom: 16px;">
                            <span class="badge badge-info">{{ ucfirst($solicitud->estado) }}</span>
                            @if($solicitud->motivo_rechazo)
                                <span style="color: #b91c1c; font-size: 14px; margin-left: 8px;">{{ $solicitud->motivo_rechazo }}</span>
                            @endif
                        </p>

                        @if(!$cerrada && $registro->tieneAvanceAutorizado())
                            @canany(['solicitudes-insumos.crear', 'solicitudes-insumos.gestionar', 'insumos.gestionar'])
                                <div style="margin-bottom: 16px;">
                                    <button class="btn btn-sm btn-secondary" type="button"
                                        data-solicitar-designado
                                        data-historia="{{ $registro->id }}"
                                        data-tratamiento="{{ $solicitud->tratamiento_id }}">
                                        Solicitar nuevamente
                                    </button>
                                </div>
                            @endcanany
                        @endif

                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th scope="col">Insumo</th>
                                        <th scope="col">Solicitado</th>
                                        <th scope="col">Entregado</th>
                                        <th scope="col">Utilizado</th>
                                        <th scope="col">Disponible</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($solicitud->detalles as $detalle)
                                        <tr>
                                            <td>{{ $detalle->insumo?->nombre }}</td>
                                            <td>{{ $detalle->cantidad_solicitada }}</td>
                                            <td>{{ $detalle->cantidad_entregada }}</td>
                                            <td>{{ $detalle->consumos->sum('cantidad_usada') }}</td>
                                            <td><strong>{{ number_format((float) $detalle->cantidad_entregada - $detalle->consumos->sum('cantidad_usada'), 2) }}</strong></td>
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
                                    class="form-grid form-grid--inline" style="margin-top: 20px; padding-top: 20px; border-top: 1px dashed var(--line);">
                                    @csrf
                                    <h4 style="grid-column: 1/-1; margin: 0 0 8px; font-size: 14px;">Registrar consumo</h4>

                                    @foreach($solicitud->detalles as $detalle)
                                        <div class="form-group">
                                            <label for="consumo-{{ $detalle->id }}">
                                                {{ $detalle->insumo?->nombre }}
                                            </label>
                                            <input id="consumo-{{ $detalle->id }}"
                                                data-detalle="{{ $detalle->id }}"
                                                type="number" class="form-control"
                                                min="0" step="0.01"
                                                max="{{ (float) $detalle->cantidad_entregada - $detalle->consumos->sum('cantidad_usada') }}"
                                                value="0">
                                        </div>
                                    @endforeach

                                    <div style="grid-column: 1/-1;">
                                        <button class="btn btn-primary" type="submit">
                                            Guardar cantidades utilizadas
                                        </button>
                                    </div>
                                    <p data-form-error role="alert" style="grid-column: 1/-1; color: #b91c1c; font-size: 13px; margin: 0;"></p>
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
                    <p style="font-size: 14px; color: var(--muted); margin-bottom: 16px;">
                        La solicitud queda registrada para este paciente y esta clínica. El servicio registra recepción, procesamiento y recojo.
                    </p>

                    @if(!$cerrada)
                        @canany(['esterilizaciones.crear', 'esterilizaciones.gestionar'])
                            <form action="{{ route('esterilizacion.store') }}" method="POST" class="form-grid">
                                @csrf
                                <input type="hidden" name="historia_clinica_id" value="{{ $registro->id }}">
                                <input type="hidden" name="habilitada" value="1">
                                <div class="form-group">
                                    <label for="esterilizacion-sobres">Sobres</label>
                                    <input id="esterilizacion-sobres" name="cantidad_sobres" type="number" min="1" max="1000" value="1" class="form-control" required>
                                </div>
                                <div class="form-group">
                                    <label for="esterilizacion-descripcion">Descripción del material</label>
                                    <input id="esterilizacion-descripcion" name="descripcion" maxlength="200" class="form-control">
                                </div>
                                <div><button class="btn btn-primary" type="submit">Solicitar esterilización</button></div>
                            </form>
                        @endcanany
                    @endif
                </div>

                <div class="card-body">
                    <div class="table-responsive">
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
                                            <strong>{{ $control->sobres_recibidos ?? 'Pendiente' }}</strong> sobres ·
                                            <strong>{{ $control->paquetes_recibidos ?? 'Pendiente' }}</strong> paquetes
                                            <br><span style="font-size: 13px; color: var(--muted);">{{ $control->descripcion }}</span>
                                        </td>
                                        <td>
                                            De este paciente
                                        </td>
                                        <td>
                                            <span class="badge badge-info">{{ $control->estado_proceso }}</span>
                                        </td>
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
                                        <td colspan="7" style="text-align: center; color: var(--muted);">No hay controles de esterilización registrados.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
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
