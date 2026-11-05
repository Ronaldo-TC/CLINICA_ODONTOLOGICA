@pushOnce('scripts', 'modal-asignacion-remision')
<script>
    (() => {
        'use strict';

        const modal = document.getElementById('modalAsignacionRemision');
        const titulo = document.getElementById('modalAsignacionRemisionTitulo');
        const contenido = document.getElementById('modalAsignacionRemisionContenido');

        if (!modal || !titulo || !contenido) return;

        window.AsignacionRemisionCompartida = true;

        let elementoApertura = null;
        let eventosBuscador = new AbortController();

        const cerrar = () => {
            modal.classList.remove('open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('modal-open');
            eventosBuscador.abort();
            eventosBuscador = new AbortController();
            elementoApertura?.focus();
        };

        const mostrarError = (formulario, errores, mensaje) => {
            formulario.querySelectorAll('[data-error-for]').forEach((elemento) => {
                elemento.textContent = '';
            });

            Object.entries(errores || {}).forEach(([campo, mensajes]) => {
                const elemento = formulario.querySelector(`[data-error-for="${campo}"]`);
                if (elemento) elemento.textContent = mensajes[0] || '';
            });

            const alerta = formulario.querySelector('[data-asignacion-error]');
            if (alerta) {
                alerta.textContent = mensaje || Object.values(errores || {})[0]?.[0] || 'Revise los datos ingresados.';
                alerta.hidden = false;
            }
        };

        const inicializarBuscador = () => {
            const buscador = contenido.querySelector('[data-estudiante-buscador]');
            const campoBusqueda = buscador?.querySelector('[data-estudiante-busqueda]');
            const campoId = buscador?.querySelector('[data-estudiante-id]');
            const resultados = buscador?.querySelector('[data-estudiante-resultados]');
            const mensajeVacio = buscador?.querySelector('[data-estudiante-vacio]');
            const contador = contenido.querySelector('[data-estudiante-contador]');
            const seleccion = contenido.querySelector('[data-estudiante-seleccion]');
            const seleccionAvatar = seleccion?.querySelector('[data-estudiante-seleccion-avatar]');
            const seleccionNombre = seleccion?.querySelector('[data-estudiante-seleccion-nombre]');
            const seleccionCi = seleccion?.querySelector('[data-estudiante-seleccion-ci]');
            const botonCambiar = seleccion?.querySelector('[data-estudiante-cambiar]');
            const opciones = Array.from(buscador?.querySelectorAll('[data-estudiante-opcion]') || []);
            let indiceActivo = -1;

            if (!buscador || !campoBusqueda || !campoId || !resultados || !mensajeVacio) return;

            const normalizar = (valor) => valor.normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLocaleLowerCase();
            const opcionesVisibles = () => opciones.filter((opcion) => !opcion.hidden);
            const cerrarResultados = () => {
                resultados.classList.remove('open');
                resultados.hidden = true;
                campoBusqueda.setAttribute('aria-expanded', 'false');
                campoBusqueda.removeAttribute('aria-activedescendant');
                indiceActivo = -1;
                opciones.forEach((opcion) => {
                    opcion.classList.remove('active');
                    opcion.setAttribute('aria-selected', 'false');
                });
            };
            const abrirResultados = () => {
                resultados.hidden = false;
                resultados.classList.add('open');
                campoBusqueda.setAttribute('aria-expanded', 'true');
            };
            const filtrar = () => {
                campoId.value = '';
                campoBusqueda.setCustomValidity('');
                const terminos = normalizar(campoBusqueda.value).trim().split(/\s+/).filter(Boolean);
                let coincidencias = 0;

                opciones.forEach((opcion) => {
                    const coincide = terminos.length > 0 && terminos.every((termino) =>
                        normalizar(opcion.dataset.busqueda || '').includes(termino));
                    opcion.hidden = !coincide;
                    opcion.classList.remove('active');
                    opcion.setAttribute('aria-selected', 'false');
                    if (coincide) coincidencias++;
                });

                mensajeVacio.textContent = terminos.length === 0
                    ? 'Escriba el CI o nombre del estudiante.'
                    : 'No se encontraron estudiantes con ese CI o nombre.';
                mensajeVacio.hidden = coincidencias > 0;
                if (contador) {
                    contador.textContent = terminos.length === 0
                        ? ''
                        : `${coincidencias} ${coincidencias === 1 ? 'coincidencia' : 'coincidencias'}`;
                }
                indiceActivo = -1;
                abrirResultados();
            };
            const seleccionar = (opcion) => {
                campoId.value = opcion.dataset.id;
                campoBusqueda.value = opcion.dataset.etiqueta || '';
                campoBusqueda.required = false;
                campoBusqueda.setCustomValidity('');
                cerrarResultados();

                if (seleccion && seleccionNombre && seleccionCi) {
                    seleccionNombre.textContent = opcion.dataset.nombre || '';
                    seleccionCi.textContent = `CI ${opcion.dataset.ci || '—'}`;
                    if (seleccionAvatar) {
                        seleccionAvatar.textContent = (opcion.dataset.nombre || '?').trim().charAt(0);
                    }
                    buscador.hidden = true;
                    seleccion.hidden = false;
                }
            };
            const moverActivo = (direccion) => {
                const visibles = opcionesVisibles();
                if (visibles.length === 0) return;
                indiceActivo = (indiceActivo + direccion + visibles.length) % visibles.length;
                opciones.forEach((opcion) => {
                    opcion.classList.remove('active');
                    opcion.setAttribute('aria-selected', 'false');
                });
                const opcionActiva = visibles[indiceActivo];
                opcionActiva.classList.add('active');
                opcionActiva.setAttribute('aria-selected', 'true');
                campoBusqueda.setAttribute('aria-activedescendant', opcionActiva.id);
                opcionActiva.scrollIntoView({ block: 'nearest' });
            };

            campoBusqueda.addEventListener('input', filtrar);
            campoBusqueda.addEventListener('focus', filtrar);
            campoBusqueda.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    moverActivo(event.key === 'ArrowDown' ? 1 : -1);
                } else if (event.key === 'Enter') {
                    const visibles = opcionesVisibles();
                    if (visibles.length > 0) {
                        event.preventDefault();
                        seleccionar(visibles[indiceActivo >= 0 ? indiceActivo : 0]);
                    }
                } else if (event.key === 'Escape') {
                    cerrarResultados();
                }
            });
            opciones.forEach((opcion) => opcion.addEventListener('click', () => seleccionar(opcion)));
            botonCambiar?.addEventListener('click', () => {
                campoId.value = '';
                campoBusqueda.value = '';
                campoBusqueda.required = true;
                campoBusqueda.setCustomValidity('');
                seleccion.hidden = true;
                buscador.hidden = false;
                campoBusqueda.focus();
                filtrar();
            });
            document.addEventListener('click', (event) => {
                if (!buscador.contains(event.target)) cerrarResultados();
            }, { signal: eventosBuscador.signal });
        };

        const abrir = async (boton) => {
            const url = boton.dataset.url || boton.getAttribute('href');
            if (!url) return;

            elementoApertura = boton;
            titulo.textContent = `Asignar estudiante · Remisión #${boton.dataset.remision || ''}`;
            contenido.innerHTML = '<div class="modal-body"><p style="color:var(--muted);">Cargando datos de la remisión...</p></div>';
            modal.classList.add('open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('modal-open');

            try {
                const response = await fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                });
                const data = await response.json();
                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'No se pudo cargar la asignación.');
                }

                titulo.textContent = data.titulo || 'Asignar estudiante';
                contenido.innerHTML = data.html;
                eventosBuscador.abort();
                eventosBuscador = new AbortController();
                inicializarBuscador();
                contenido.querySelector('[autofocus]')?.focus();
            } catch (error) {
                contenido.innerHTML = '<div class="modal-body"><div class="alert alert-danger" data-carga-error></div></div>';
                contenido.querySelector('[data-carga-error]').textContent = error.message;
            }
        };

        document.addEventListener('click', (event) => {
            const boton = event.target.closest('[data-asignar-estudiante]');
            if (!boton) return;
            event.preventDefault();
            abrir(boton);
        });

        modal.addEventListener('click', (event) => {
            if (event.target === modal || event.target.closest('[data-asignacion-close]')) {
                cerrar();
            }
        });

        modal.addEventListener('submit', async (event) => {
            const formulario = event.target.closest('#formAsignacionRemision');
            if (!formulario) return;
            event.preventDefault();

            const estudianteId = formulario.querySelector('[data-estudiante-id]');
            const estudianteBusqueda = formulario.querySelector('[data-estudiante-busqueda]');
            if (!estudianteId?.value) {
                estudianteBusqueda?.setCustomValidity('Busque y seleccione un estudiante antes de continuar.');
                estudianteBusqueda?.reportValidity();
                return;
            }

            const boton = formulario.querySelector('[data-asignacion-submit]');
            if (boton) boton.disabled = true;

            try {
                const response = await fetch(formulario.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: new FormData(formulario),
                });
                const data = await response.json();

                if (response.status === 422) {
                    mostrarError(formulario, data.errors, data.message);
                    return;
                }
                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'No se pudo registrar la asignación.');
                }

                cerrar();
                if (window.mostrarToast) {
                    window.mostrarToast('success', data.message);
                } else {
                    window.AdmisionesLista?.toast('success', data.message);
                }
                window.dispatchEvent(new CustomEvent('remision:asignada', { detail: data }));
            } catch (error) {
                mostrarError(formulario, {}, error.message);
            } finally {
                if (boton) boton.disabled = false;
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && modal.classList.contains('open')) {
                cerrar();
            }
        });
    })();
</script>
@endPushOnce
