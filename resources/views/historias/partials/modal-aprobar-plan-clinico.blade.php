<div class="modal-backdrop" id="modalAprobarPlanClinico" aria-hidden="true">
    <div class="modal modal-lg aprobar-plan-modal" role="dialog" aria-modal="true" aria-labelledby="modalAprobarPlanClinicoTitulo" aria-describedby="modalAprobarPlanClinicoDescripcion" tabindex="-1">
        <form id="formAprobarPlanClinico" method="POST">
            @csrf

            <div class="modal-header">
                <div class="aprobar-plan-modal__heading">
                    <span class="aprobar-plan-modal__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M12 3.5 19 6v5.4c0 4.1-2.5 7.7-7 9.1-4.5-1.4-7-5-7-9.1V6l7-2.5Z" />
                            <path d="m8.8 12 2.1 2.1 4.5-4.6" />
                        </svg>
                    </span>
                    <div>
                        <span class="aprobar-plan-modal__eyebrow">Autorizaci&oacute;n cl&iacute;nica</span>
                        <h3 id="modalAprobarPlanClinicoTitulo">Aprobar plan cl&iacute;nico</h3>
                        <p class="aprobar-plan-modal__subtitle">Revisa los elementos pendientes antes de enviarlos a Caja.</p>
                    </div>
                </div>
                <button type="button" class="modal-close" data-aprobar-plan-close aria-label="Cerrar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </button>
            </div>

            <div class="modal-body">
                <div class="aprobar-plan-modal__notice" id="modalAprobarPlanClinicoDescripcion" role="note">
                    <span class="aprobar-plan-modal__notice-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="8.5" />
                            <path d="M12 10.5v5" />
                            <path d="M12 7.5h.01" />
                        </svg>
                    </span>
                    <div>
                        <strong>Confirmaci&oacute;n de autorizaci&oacute;n</strong>
                        <p>Se confirmar&aacute;n todos los tratamientos, estudios radiol&oacute;gicos y solicitudes de insumos pendientes.</p>
                    </div>
                </div>

                <div class="aprobar-plan-modal__patient">
                    <span class="aprobar-plan-modal__patient-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <circle cx="12" cy="8" r="3.2" />
                            <path d="M5.5 20c.7-3.4 2.8-5.2 6.5-5.2s5.8 1.8 6.5 5.2" />
                        </svg>
                    </span>
                    <div>
                        <span class="aprobar-plan-modal__patient-label">Paciente</span>
                        <strong class="aprobar-plan-modal__patient-name" id="modalAprobarPlanClinicoPaciente">â€”</strong>
                        <span class="aprobar-plan-modal__patient-file">Ficha <strong id="modalAprobarPlanClinicoFicha">â€”</strong></span>
                    </div>
                </div>

                <div class="aprobar-plan-modal__summary" aria-label="Resumen de elementos pendientes">
                    <div class="aprobar-plan-modal__summary-item">
                        <span class="aprobar-plan-modal__summary-label">Tratamientos</span>
                        <strong class="aprobar-plan-modal__summary-value" data-plan-count="tratamientos">0</strong>
                    </div>
                    <div class="aprobar-plan-modal__summary-item">
                        <span class="aprobar-plan-modal__summary-label">Estudios radiol&oacute;gicos</span>
                        <strong class="aprobar-plan-modal__summary-value" data-plan-count="radiologias">0</strong>
                    </div>
                    <div class="aprobar-plan-modal__summary-item">
                        <span class="aprobar-plan-modal__summary-label">Solicitudes de insumos</span>
                        <strong class="aprobar-plan-modal__summary-value" data-plan-count="insumos">0</strong>
                    </div>
                </div>

                <div class="aprobar-plan-modal__details" id="modalAprobarPlanClinicoDetalles" aria-live="polite" aria-busy="true">
                    <div class="aprobar-plan-modal__state aprobar-plan-modal__state--loading">Cargando detalle del plan cl&iacute;nico&hellip;</div>
                </div>

                <p class="aprobar-plan-modal__note">Despu&eacute;s de la aprobaci&oacute;n, Caja podr&aacute; continuar con el cobro de los servicios autorizados.</p>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-aprobar-plan-close>Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btnConfirmarAprobarPlanClinico" disabled>
                    <x-icono nombre="autorizar" /> Aprobar plan cl&iacute;nico
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    (() => {
        const modal = document.getElementById('modalAprobarPlanClinico');
        const modalDialog = modal?.querySelector('.aprobar-plan-modal');
        const form = document.getElementById('formAprobarPlanClinico');
        const paciente = document.getElementById('modalAprobarPlanClinicoPaciente');
        const ficha = document.getElementById('modalAprobarPlanClinicoFicha');
        const detalles = document.getElementById('modalAprobarPlanClinicoDetalles');
        const confirmar = document.getElementById('btnConfirmarAprobarPlanClinico');
        const contadores = Object.fromEntries(
            [...document.querySelectorAll('[data-plan-count]')]
                .map((contador) => [contador.dataset.planCount, contador]),
        );
        let elementoEnfocadoAntesDeAbrir = null;

        if (!modal || !modalDialog || !form || !paciente || !ficha || !detalles || !confirmar) {
            return;
        }

        const crearEstado = (mensaje, tipo = '') => {
            const estado = document.createElement('div');
            estado.className = `aprobar-plan-modal__state${tipo ? ` aprobar-plan-modal__state--${tipo}` : ''}`;
            estado.textContent = mensaje;

            return estado;
        };

        const crearItem = (titulo, meta = '') => {
            const item = document.createElement('li');
            const marcador = document.createElement('span');
            const contenido = document.createElement('div');
            const nombre = document.createElement('span');

            item.className = 'aprobar-plan-section__item';
            marcador.className = 'aprobar-plan-section__marker';
            marcador.setAttribute('aria-hidden', 'true');
            marcador.textContent = '\u2713';
            nombre.className = 'aprobar-plan-section__item-title';
            nombre.textContent = titulo;
            contenido.append(nombre);

            if (meta) {
                const detalle = document.createElement('span');
                detalle.className = 'aprobar-plan-section__item-meta';
                detalle.textContent = meta;
                contenido.append(detalle);
            }

            item.append(marcador, contenido);

            return item;
        };

        const crearSeccion = (titulo, items) => {
            const seccion = document.createElement('section');
            const encabezado = document.createElement('div');
            const nombre = document.createElement('span');
            const cantidad = document.createElement('span');
            const lista = document.createElement('ul');

            seccion.className = 'aprobar-plan-section';
            encabezado.className = 'aprobar-plan-section__header';
            nombre.className = 'aprobar-plan-section__title';
            nombre.textContent = titulo;
            cantidad.className = 'aprobar-plan-section__count';
            cantidad.textContent = items.length;
            cantidad.setAttribute('aria-label', `${items.length} elemento${items.length === 1 ? '' : 's'}`);
            lista.className = 'aprobar-plan-section__list';
            items.forEach(({ titulo: itemTitulo, meta }) => lista.append(crearItem(itemTitulo, meta)));
            encabezado.append(nombre, cantidad);
            seccion.append(encabezado, lista);

            return seccion;
        };

        const formatoMoneda = new Intl.NumberFormat('es-BO', {
            style: 'currency',
            currency: 'BOB',
            minimumFractionDigits: 2,
        });

        const actualizarContadores = (plan) => {
            Object.entries({
                tratamientos: plan.tratamientos.length,
                radiologias: plan.radiologias.length,
                insumos: plan.insumos.length,
            }).forEach(([tipo, cantidad]) => {
                if (contadores[tipo]) {
                    contadores[tipo].textContent = cantidad;
                }
            });
        };

        const mostrarDetalles = (respuesta) => {
            const datos = respuesta?.data && typeof respuesta.data === 'object' ? respuesta.data : respuesta;
            const convertirLista = (valor) => Array.isArray(valor)
                ? valor
                : (valor && typeof valor === 'object' ? Object.values(valor) : []);
            const plan = {
                tratamientos: convertirLista(datos?.tratamientos),
                radiologias: convertirLista(datos?.radiologias),
                insumos: convertirLista(datos?.insumos),
            };
            const tratamientos = plan.tratamientos.map((tratamiento) => {
                const pieza = tratamiento.pieza ? `Pieza ${tratamiento.pieza}` : '';
                const costo = tratamiento.costo === null
                    ? 'Sin precio asignado'
                    : formatoMoneda.format(tratamiento.costo);

                return { titulo: tratamiento.nombre, meta: [pieza, costo].filter(Boolean).join(' \u00b7 ') };
            });
            const radiologias = plan.radiologias.map((radiologia) => ({ titulo: radiologia.descripcion }));
            const insumos = plan.insumos.map((solicitud) => {
                const materiales = Array.isArray(solicitud.detalles)
                    ? solicitud.detalles.map((detalle) => `${detalle.nombre} \u00d7 ${detalle.cantidad}`).join(', ')
                    : '';

                return {
                    titulo: solicitud.tratamiento,
                    meta: materiales || 'Sin insumos detallados',
                };
            });
            const secciones = [
                ['Tratamientos', tratamientos],
                ['Estudios radiol\u00f3gicos', radiologias],
                ['Solicitudes de insumos', insumos],
            ].filter(([, items]) => items.length > 0);

            actualizarContadores(plan);
            detalles.replaceChildren();
            detalles.setAttribute('aria-busy', 'false');

            if (secciones.length === 0) {
                detalles.append(crearEstado('No hay elementos pendientes para aprobar en este plan.', 'empty'));
                confirmar.disabled = true;

                return;
            }

            secciones.forEach(([titulo, items]) => detalles.append(crearSeccion(titulo, items)));
            confirmar.disabled = false;
        };

        const mostrarError = () => {
            detalles.replaceChildren(crearEstado('No se pudo cargar el detalle del plan. Int\u00e9ntalo nuevamente.', 'error'));
            detalles.setAttribute('aria-busy', 'false');
            confirmar.disabled = true;
        };

        const abrir = async (boton) => {
            elementoEnfocadoAntesDeAbrir = document.activeElement;
            form.action = boton.dataset.aprobarPlanUrl;
            paciente.textContent = boton.dataset.paciente || 'Este paciente';
            ficha.textContent = boton.dataset.ficha || '\u2014';
            detalles.replaceChildren(crearEstado('Cargando detalle del plan cl\u00ednico\u2026', 'loading'));
            detalles.setAttribute('aria-busy', 'true');
            Object.values(contadores).forEach((contador) => {
                contador.textContent = '0';
            });
            confirmar.disabled = true;
            modal.classList.add('open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('modal-open');
            modalDialog.focus();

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
                console.error('[Historias] Error al cargar el plan cl\u00ednico:', error);
                mostrarError();
            }
        };

        const cerrar = () => {
            modal.classList.remove('open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('modal-open');

            if (elementoEnfocadoAntesDeAbrir instanceof HTMLElement) {
                elementoEnfocadoAntesDeAbrir.focus();
            }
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
