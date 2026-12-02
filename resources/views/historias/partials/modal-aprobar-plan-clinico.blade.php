<div class="modal-backdrop" id="modalAprobarPlanClinico">
    <div class="modal modal-lg" role="dialog" aria-modal="true" aria-labelledby="modalAprobarPlanClinicoTitulo" aria-describedby="modalAprobarPlanClinicoDescripcion">
        <form id="formAprobarPlanClinico" method="POST">
            @csrf

            <div class="modal-header">
                <h3 id="modalAprobarPlanClinicoTitulo">Aprobar plan clínico</h3>
                <button type="button" class="modal-close" data-aprobar-plan-close aria-label="Cerrar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </button>
            </div>

            <div class="modal-body">
                <p id="modalAprobarPlanClinicoDescripcion">
                    Confirmarás todos los tratamientos, estudios radiológicos y solicitudes de insumos pendientes del plan.
                </p>
                <p><strong id="modalAprobarPlanClinicoPaciente"></strong></p>
                <div id="modalAprobarPlanClinicoDetalles" aria-live="polite">
                    <p class="text-muted">Cargando detalle del plan clínico…</p>
                </div>
                <p class="text-muted">Después de la aprobación, Caja podrá continuar con el cobro de los servicios autorizados.</p>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-aprobar-plan-close>Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btnConfirmarAprobarPlanClinico">
                    <x-icono nombre="autorizar" /> Aprobar plan clínico
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    (() => {
        const modal = document.getElementById('modalAprobarPlanClinico');
        const form = document.getElementById('formAprobarPlanClinico');
        const paciente = document.getElementById('modalAprobarPlanClinicoPaciente');
        const detalles = document.getElementById('modalAprobarPlanClinicoDetalles');
        const confirmar = document.getElementById('btnConfirmarAprobarPlanClinico');

        if (!modal || !form || !paciente || !detalles || !confirmar) {
            return;
        }

        const crearItem = (texto) => {
            const item = document.createElement('li');
            item.textContent = texto;

            return item;
        };

        const crearSeccion = (titulo, items) => {
            const seccion = document.createElement('div');
            const encabezado = document.createElement('strong');
            const lista = document.createElement('ul');

            encabezado.textContent = `${titulo} (${items.length})`;
            items.forEach((item) => lista.append(crearItem(item)));
            seccion.append(encabezado, lista);

            return seccion;
        };

        const formatoMoneda = new Intl.NumberFormat('es-BO', {
            style: 'currency',
            currency: 'BOB',
            minimumFractionDigits: 2,
        });

        const mostrarDetalles = (plan) => {
            detalles.replaceChildren();

            const tratamientos = plan.tratamientos.map((tratamiento) => {
                const pieza = tratamiento.pieza ? ` · Pieza ${tratamiento.pieza}` : '';
                const costo = tratamiento.costo === null ? ' · Sin precio asignado' : ` · ${formatoMoneda.format(tratamiento.costo)}`;

                return `${tratamiento.nombre}${pieza}${costo}`;
            });
            const radiologias = plan.radiologias.map((radiologia) => radiologia.descripcion);
            const insumos = plan.insumos.map((solicitud) => {
                const materiales = solicitud.detalles.map((detalle) => `${detalle.nombre} × ${detalle.cantidad}`).join(', ');

                return `${solicitud.tratamiento}: ${materiales || 'Sin insumos detallados'}`;
            });
            const secciones = [
                ['Tratamientos', tratamientos],
                ['Estudios radiológicos', radiologias],
                ['Solicitudes de insumos', insumos],
            ].filter(([, items]) => items.length > 0);

            if (secciones.length === 0) {
                detalles.textContent = 'No hay elementos pendientes para aprobar en este plan.';
                confirmar.disabled = true;

                return;
            }

            secciones.forEach(([titulo, items]) => detalles.append(crearSeccion(titulo, items)));
            confirmar.disabled = false;
        };

        const mostrarError = () => {
            detalles.textContent = 'No se pudo cargar el detalle del plan. Inténtalo nuevamente.';
            confirmar.disabled = true;
        };

        const abrir = async (boton) => {
            form.action = boton.dataset.aprobarPlanUrl;
            paciente.textContent = `${boton.dataset.paciente} · Ficha #${boton.dataset.ficha}`;
            detalles.textContent = 'Cargando detalle del plan clínico…';
            confirmar.disabled = true;
            modal.classList.add('open');
            document.body.classList.add('modal-open');

            try {
                const respuesta = await fetch(boton.dataset.detallePlanUrl, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                if (!respuesta.ok) {
                    throw new Error(`HTTP ${respuesta.status}`);
                }

                mostrarDetalles(await respuesta.json());
                confirmar.focus();
            } catch (error) {
                console.error('[Historias] Error al cargar el plan clínico:', error);
                mostrarError();
            }
        };

        const cerrar = () => {
            modal.classList.remove('open');
            document.body.classList.remove('modal-open');
        };

        document.addEventListener('click', (event) => {
            const boton = event.target.closest('[data-aprobar-plan-clinico]');
            if (boton) {
                abrir(boton);
                return;
            }

            if (event.target.closest('[data-aprobar-plan-close]') || event.target === modal) {
                cerrar();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && modal.classList.contains('open')) {
                cerrar();
            }
        });
    })();
</script>
@endpush
