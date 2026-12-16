<div class="seguimiento-compose seguimiento-quick-actions">
    <span class="seguimiento-quick-actions__label">Acciones rápidas</span>
    <div class="seguimiento-actions" aria-label="Acciones rápidas de la historia clínica">
        @if($puedeCrearTratamiento && $seccionActual !== 'tratamientos')
            <button type="button" class="btn btn-sm btn-secondary"
                data-historia-seguimiento="{{ $registro->id }}" data-seguimiento-seccion="tratamientos"
                data-seguimiento-titulo="Tratamientos" data-seguimiento-abrir-formulario="true">
                + Proponer un nuevo tratamiento
            </button>
        @endif

        @if($puedeSolicitarRadiologia && $seccionActual !== 'radiologia')
            <button type="button" class="btn btn-sm btn-secondary"
                data-historia-seguimiento="{{ $registro->id }}" data-seguimiento-seccion="radiologia"
                data-seguimiento-titulo="Estudios radiológicos" data-seguimiento-abrir-formulario="true">
                + Solicitar un estudio radiológico
            </button>
        @endif

        @if($puedeSolicitarInsumos && $seccionActual !== 'solicitudes')
            <button type="button" class="btn btn-sm btn-secondary"
                data-historia-seguimiento="{{ $registro->id }}" data-seguimiento-seccion="solicitudes"
                data-seguimiento-titulo="Solicitudes de insumos">
                + Nueva solicitud de insumos
            </button>
        @endif

        @if($puedeEditarArchivos && $seccionActual !== 'archivos')
            <button type="button" class="btn btn-sm btn-secondary"
                data-historia-seguimiento="{{ $registro->id }}" data-seguimiento-seccion="archivos"
                data-seguimiento-titulo="Archivos adjuntos" data-seguimiento-abrir-formulario="true">
                + Adjuntar un nuevo archivo
            </button>
        @endif
    </div>
</div>
