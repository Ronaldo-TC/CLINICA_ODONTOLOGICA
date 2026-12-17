@php($esPortalEstudiante = auth()->user()->hasAnyRole(['estudiante', 'interno']))
@php($puedeAdministrarHistorias = $puedeAdministrarHistorias ?? (! $esPortalEstudiante && auth()->user()->canAny(['historias.editar', 'historias.eliminar'])))

@forelse ($items as $historia)
    @php($historiaCerrada = $historia->fecha_fin !== null || in_array($historia->estado, ['cerrada', 'finalizada', 'culminada', 'completada', 'cancelada', 'completado', 'culminado', 'cancelado'], true))
    @php($tratamientosYAvancesPendientes = ($historia->tratamientos_pendientes_autorizacion_count ?? 0) + ($historia->avances_pendientes_autorizacion_count ?? 0))
    <tr data-id="{{ $historia->id }}">
        <td>
            <div class="student-table-patient">
                <span class="student-table-patient__icon" aria-hidden="true"><x-icono nombre="ficha" /></span>
                <div>
                    <strong>{{ $historia->paciente?->nombre_completo ?? 'Paciente sin nombre' }}</strong>
                    <span>Ficha #{{ $historia->admision?->numero_ficha ?? $historia->admision_id }}</span>
                    <small>CI: {{ $historia->paciente?->ci ?: 'Sin registro' }}</small>
                </div>
            </div>
        </td>

        <td>
            <span class="student-table-date">{{ $historia->fecha_inicio?->format('d/m/Y') ?? $historia->created_at?->format('d/m/Y') ?? 'Sin fecha' }}</span>
        </td>

        <td>
            <div class="student-table-stack">
                <strong>{{ $historia->clinica?->especialidad ?? 'Sin especialidad' }}</strong>
                @unless($esPortalEstudiante)
                    <span><b>Estudiante:</b> {{ $historia->estudiante?->nombre_completo ?? 'Sin asignar' }}</span>
                @endunless
                <span><b>Docente:</b> {{ $historia->docente?->nombre_completo ?? 'Sin asignar' }}</span>
            </div>
        </td>

        <td>
            <div class="student-table-stack">
                @if ($historia->autorizado)
                    <span class="badge badge-success">Autorizado</span>
                @elseif ($historia->estado_revision)
                    <span class="badge badge-warning">En revisión</span>
                @else
                    <span class="badge badge-muted">Pendiente</span>
                @endif
                <span><b>Estado:</b> {{ ucfirst($historia->estado ?: 'pendiente') }}</span>
                <span><b>Tratamientos:</b> {{ $historia->tratamientos_realizados_count ?? 0 }}</span>
            </div>
        </td>

        <td>
            <div class="student-table-main-actions">
                @if (! $esPortalEstudiante
                    && auth()->user()->hasRole('docente')
                    && (int) $historia->docente_id === (int) auth()->id()
                    && $historia->autorizado
                    && ! $historiaCerrada
                    && (($historia->tratamientos_pendientes_autorizacion_count ?? 0) > 0
                        || ($historia->solicitudes_radiologicas_pendientes_count ?? 0) > 0
                        || ($historia->solicitudes_insumos_pendientes_count ?? 0) > 0))
                    @canany(['atenciones.autorizar', 'atenciones.gestionar'])
                        <button type="button" class="btn btn-sm btn-primary" data-aprobar-plan-clinico
                            data-aprobar-plan-url="{{ route('historias.aprobar-plan-clinico', $historia) }}"
                            data-detalle-plan-url="{{ route('historias.plan-clinico-pendiente', $historia) }}"
                            data-paciente="{{ $historia->paciente?->nombre_completo ?? 'este paciente' }}"
                            data-ficha="{{ $historia->admision?->numero_ficha ?? $historia->admision_id }}" aria-haspopup="dialog">
                            <x-icono nombre="autorizar" /> Aprobar todo el plan clínico
                        </button>
                    @endcanany
                @endif
                <a class="btn btn-sm btn-primary" href="{{ $esPortalEstudiante ? route('estudiante.historia', $historia->id) : route('historias.show', $historia->id) }}">
                    <x-icono nombre="historia" /> Abrir historia
                </a>
                <a class="btn btn-sm btn-secondary" href="{{ route('admisiones.show', ['admision' => $historia->admision_id, 'origen' => 'historias']) }}">
                    <x-icono nombre="ficha" /> Ver ficha
                </a>
            </div>

            <details class="student-table-more">
                <summary>Seguimiento clínico</summary>
                <div class="student-table-more__actions">
                    @if($esPortalEstudiante)
                        <button type="button" class="btn btn-sm btn-secondary estudiante-modal-action"
                            data-historia-seguimiento="{{ $historia->id }}" data-seguimiento-seccion="tratamientos"
                            data-seguimiento-titulo="Tratamientos" aria-haspopup="dialog">
                            <x-icono nombre="tratamientos" /> Gestionar tratamientos
                            @if($tratamientosYAvancesPendientes > 0)
                                <span class="badge badge-warning" data-seguimiento-contador="tratamientos">{{ $tratamientosYAvancesPendientes }}</span>
                            @endif
                        </button>
                    @else
                        <a class="btn btn-sm btn-secondary" href="{{ route('historias.show', $historia->id) }}#tratamientos"
                            data-historia-seguimiento="{{ $historia->id }}" data-seguimiento-seccion="tratamientos"
                            data-seguimiento-titulo="Tratamientos">
                            <x-icono nombre="tratamientos" /> Ver tratamientos
                            @if($tratamientosYAvancesPendientes > 0)
                                <span class="badge badge-warning" data-seguimiento-contador="tratamientos">{{ $tratamientosYAvancesPendientes }}</span>
                            @endif
                        </a>
                    @endif
                    @if($esPortalEstudiante)
                        <button type="button" class="btn btn-sm btn-secondary estudiante-modal-action"
                            data-historia-seguimiento="{{ $historia->id }}" data-seguimiento-seccion="radiologia"
                            data-seguimiento-titulo="Estudios radiológicos" aria-haspopup="dialog">
                            <x-icono nombre="radiologia" /> {{ $historiaCerrada ? 'Ver radiología' : 'Solicitar radiología' }}
                            @if(($historia->solicitudes_radiologicas_pendientes_count ?? 0) > 0)
                                <span class="badge badge-warning" data-seguimiento-contador="radiologia">{{ $historia->solicitudes_radiologicas_pendientes_count }}</span>
                            @endif
                        </button>
                    @else
                        <a class="btn btn-sm btn-secondary" href="{{ route('historias.show', $historia->id) }}#radiologia"
                            data-historia-seguimiento="{{ $historia->id }}" data-seguimiento-seccion="radiologia"
                            data-seguimiento-titulo="Estudios radiológicos">
                            <x-icono nombre="radiologia" /> Revisar radiología
                            @if(($historia->solicitudes_radiologicas_pendientes_count ?? 0) > 0)
                                <span class="badge badge-warning" data-seguimiento-contador="radiologia">{{ $historia->solicitudes_radiologicas_pendientes_count }}</span>
                            @endif
                        </a>
                    @endif

                    @if($esPortalEstudiante)
                        <button type="button" class="btn btn-sm btn-secondary estudiante-modal-action"
                            data-historia-seguimiento="{{ $historia->id }}" data-seguimiento-seccion="recibos"
                            data-seguimiento-titulo="Recibos de Caja" aria-haspopup="dialog">
                            <x-icono nombre="recibo" /> Ver pagos
                            @if(($historia->recibos_count ?? 0) > 0)
                                <span class="badge badge-info" data-seguimiento-contador="recibos">{{ $historia->recibos_count }}</span>
                            @endif
                        </button>
                    @else
                        @canany(['cajas.ver', 'cajas.gestionar'])
                            <a class="btn btn-sm btn-secondary" href="{{ route('historias.show', $historia->id) }}#cajas"
                                data-historia-seguimiento="{{ $historia->id }}" data-seguimiento-seccion="recibos"
                                data-seguimiento-titulo="Recibos de Caja">
                                <x-icono nombre="recibo" /> Ver recibos
                                @if(($historia->recibos_count ?? 0) > 0)
                                    <span class="badge badge-info" data-seguimiento-contador="recibos">{{ $historia->recibos_count }}</span>
                                @endif
                            </a>
                        @endcanany
                    @endif

                    @canany(['solicitudes-insumos.ver', 'solicitudes-insumos.gestionar', 'insumos.gestionar'])
                        @if($esPortalEstudiante)
                            <button type="button" class="btn btn-sm btn-primary estudiante-modal-action"
                                data-historia-seguimiento="{{ $historia->id }}" data-seguimiento-seccion="solicitudes"
                                data-seguimiento-titulo="Solicitudes de insumos" aria-haspopup="dialog">
                                <x-icono nombre="insumos" /> Solicitar insumos
                                @if(($historia->solicitudes_insumos_pendientes_count ?? 0) > 0)
                                    <span class="badge badge-warning" data-seguimiento-contador="solicitudes">{{ $historia->solicitudes_insumos_pendientes_count }}</span>
                                @endif
                            </button>
                            @unless($historiaCerrada)
                                @canany(['solicitudes-insumos.crear', 'solicitudes-insumos.gestionar', 'insumos.gestionar'])
                                    <!-- <button type="button" class="btn btn-sm btn-primary" data-solicitar-designado data-historia="{{ $historia->id }}">
                                        Solicitar insumos
                                    </button> -->
                                @endcanany
                            @endunless
                        @else
                            <a class="btn btn-sm btn-secondary" href="{{ route('historias.show', $historia->id) }}#insumos"
                                data-historia-seguimiento="{{ $historia->id }}" data-seguimiento-seccion="solicitudes"
                                data-seguimiento-titulo="Solicitudes de insumos">
                                <x-icono nombre="insumos" /> Solicitudes de insumos
                                @if(($historia->solicitudes_insumos_pendientes_count ?? 0) > 0)
                                    <span class="badge badge-warning" data-seguimiento-contador="solicitudes">{{ $historia->solicitudes_insumos_pendientes_count }}</span>
                                @endif
                            </a>
                        @endif
                    @endcanany

                    @canany(['esterilizaciones.ver', 'esterilizaciones.gestionar'])
                        @if($esPortalEstudiante)
                            <button type="button" class="btn btn-sm btn-secondary estudiante-modal-action"
                                data-historia-seguimiento="{{ $historia->id }}" data-seguimiento-seccion="controles"
                            data-seguimiento-titulo="Controles de esterilización" aria-haspopup="dialog">
                            <x-icono nombre="control" /> Ver controles
                            @if(($historia->controles_esterilizacion_count ?? 0) > 0)
                                <span class="badge badge-info" data-seguimiento-contador="controles">{{ $historia->controles_esterilizacion_count }}</span>
                            @endif
                        </button>
                        @else
                            <a class="btn btn-sm btn-secondary" href="{{ route('historias.show', $historia->id) }}#esterilizaciones"
                                data-historia-seguimiento="{{ $historia->id }}" data-seguimiento-seccion="controles"
                                data-seguimiento-titulo="Controles de esterilización">
                                <x-icono nombre="control" /> Ver controles
                                @if(($historia->controles_esterilizacion_count ?? 0) > 0)
                                    <span class="badge badge-info" data-seguimiento-contador="controles">{{ $historia->controles_esterilizacion_count }}</span>
                                @endif
                            </a>
                        @endif
                    @endcanany

                    @if($esPortalEstudiante)
                        <button type="button" class="btn btn-sm btn-secondary estudiante-modal-action"
                            data-historia-seguimiento="{{ $historia->id }}" data-seguimiento-seccion="archivos"
                            data-seguimiento-titulo="Archivos adjuntos" aria-haspopup="dialog">
                            <x-icono nombre="archivos" /> Gestionar archivos
                            @if(($historia->archivos_count ?? 0) > 0)
                                <span class="badge badge-info" data-seguimiento-contador="archivos">{{ $historia->archivos_count }}</span>
                            @endif
                        </button>
                    @else
                        <a class="btn btn-sm btn-secondary" href="{{ route('historias.show', $historia->id) }}"
                            data-historia-seguimiento="{{ $historia->id }}" data-seguimiento-seccion="archivos"
                            data-seguimiento-titulo="Archivos adjuntos">
                            <x-icono nombre="archivos" /> Ver archivos
                            @if(($historia->archivos_count ?? 0) > 0)
                                <span class="badge badge-info" data-seguimiento-contador="archivos">{{ $historia->archivos_count }}</span>
                            @endif
                        </a>
                    @endif
                </div>
            </details>
        </td>

        @if($puedeAdministrarHistorias)
        <td>
            <div class="student-table-main-actions">
                @if (! $historia->autorizado)
                    @canany(['historias.autorizar', 'historias.gestionar'])
                        <form method="POST" action="{{ route('historias.autorizar', $historia->id) }}">
                            @csrf
                            <button class="btn btn-sm btn-primary" type="submit">
                                <x-icono nombre="autorizar" /> Autorizar historia
                            </button>
                        </form>
                    @endcanany
                @endif

                @can('historias.editar')
                    <button type="button" class="btn btn-sm btn-secondary" data-action="editar" data-id="{{ $historia->id }}">
                        <x-icono nombre="editar" /> Editar
                    </button>
                @endcan

                @can('historias.eliminar')
                    <button type="button" class="btn btn-sm btn-danger" data-action="eliminar" data-id="{{ $historia->id }}"
                        data-nombre="Historia #{{ $historia->id }}">
                        <x-icono nombre="eliminar" /> Eliminar
                    </button>
                @endcan
            </div>
        </td>
        @endif
    </tr>
@empty
    <tr>
        <td colspan="{{ $puedeAdministrarHistorias ? 6 : 5 }}">
            <div class="empty-state">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                    <polyline points="14 2 14 8 20 8" />
                    <line x1="16" y1="13" x2="8" y2="13" />
                    <line x1="16" y1="17" x2="8" y2="17" />
                </svg>
                <p>No hay historias clínicas registradas</p>
            </div>
        </td>
    </tr>
@endforelse
