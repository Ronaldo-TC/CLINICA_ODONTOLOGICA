@if(auth()->user()->hasAnyRole(['insumos', 'admin']))
<div class="modal-backdrop" id="modalReposicionInsumos">
    <div class="modal modal-reposicion" role="dialog" aria-modal="true" aria-labelledby="modalReposicionTitulo">
        <form id="formReposicionInsumos" action="{{ route('insumos.reposiciones-crear') }}" method="POST">
            @csrf
            <div class="modal-header">
                <div>
                    <span class="reposicion-eyebrow">ABASTECIMIENTO</span>
                    <h3 id="modalReposicionTitulo">Solicitud de reposición</h3>
                </div>
                <button type="button" class="modal-close" data-reposicion-cerrar aria-label="Cerrar">×</button>
            </div>
            <div class="modal-body">
                <div class="reposicion-aviso">
                    <strong id="reposicion-disponibles">{{ $insumos->count() }} insumo(s) requieren reposición</strong>
                    <span>Jefatura validará la necesidad y Dirección aprobará el abastecimiento antes de registrar la recepción.</span>
                </div>

                <div class="form-group">
                    <label for="reposicion-justificacion">Justificación de la solicitud <span class="req">*</span></label>
                    <textarea id="reposicion-justificacion" name="observaciones" class="form-control" rows="3"
                        minlength="10" maxlength="2000" required
                        placeholder="Explique por qué se necesita reponer estos materiales..."></textarea>
                    <small>Entre 10 y 2000 caracteres.</small>
                </div>

                <div class="reposicion-materiales-heading">
                    <div>
                        <strong>Materiales solicitados</strong>
                        <small>Solo aparecen insumos cuyo stock alcanzó o bajó del mínimo.</small>
                    </div>
                    <button type="button" class="btn btn-sm btn-secondary" id="reposicion-agregar">+ Agregar material</button>
                </div>

                <div id="reposicion-materiales"></div>
                <p id="reposicion-modal-error" class="form-error reposicion-error" role="alert" aria-live="polite"></p>

                <template id="reposicion-material-template">
                    <div class="reposicion-material" data-material>
                        <div class="form-group">
                            <label>Insumo y clínica <span class="req">*</span></label>
                            <select class="form-control" data-insumo required>
                                <option value="">Seleccione un insumo</option>
                                @foreach($insumos as $insumo)
                                <option value="{{ $insumo->id }}"
                                    data-reposicion-insumo="{{ $insumo->id }}"
                                    data-stock="{{ $insumo->cantidad_numerica }}"
                                    data-minimo="{{ $insumo->stock_minimo }}"
                                    data-unidad="{{ $insumo->cantidad }}">
                                    {{ $insumo->nombre }} · {{ $insumo->clinica?->especialidad }} · stock {{ $insumo->cantidad_numerica }} / mínimo {{ $insumo->stock_minimo }}
                                </option>
                                @endforeach
                            </select>
                            <small data-stock-resumen>Seleccione el material para consultar su stock.</small>
                        </div>
                        <div class="form-group reposicion-cantidad">
                            <label>Cantidad solicitada <span class="req">*</span></label>
                            <input data-cantidad class="form-control" type="number" min="0.01" step="0.01" max="99999999.99" required placeholder="0.00">
                        </div>
                        <button type="button" class="btn btn-sm btn-danger reposicion-quitar" data-quitar aria-label="Quitar material">Quitar</button>
                    </div>
                </template>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-reposicion-cerrar>Cancelar</button>
                <button type="submit" class="btn btn-primary">Enviar solicitud</button>
            </div>
        </form>
    </div>
</div>
@endif

<p id="reposicion-error" class="form-error reposicion-error-general" role="alert" aria-live="polite"></p>

@push('styles')
<style>
    .reposicion-subtitulo { margin-top: 3px; color: var(--muted); font-size: 12px; }
    .reposicion-filtros { max-width: 360px; padding-bottom: 14px; }
    .modal-reposicion { width: min(920px, calc(100vw - 28px)); max-height: min(92vh, 900px); }
    .modal-reposicion .modal-body { overflow-y: auto; }
    .reposicion-eyebrow { color: var(--teal); font-size: 10px; font-weight: 800; letter-spacing: .13em; }
    .reposicion-aviso { display: grid; gap: 3px; margin-bottom: 18px; padding: 13px 15px; border: 1px solid var(--info-border); border-radius: 12px; background: var(--info-bg); color: var(--ink); }
    .reposicion-aviso span { color: var(--muted); font-size: 12px; }
    .reposicion-materiales-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 20px 0 10px; }
    .reposicion-materiales-heading strong, .reposicion-materiales-heading small { display: block; }
    .reposicion-materiales-heading small { margin-top: 2px; color: var(--muted); }
    #reposicion-materiales { display: grid; gap: 10px; }
    .reposicion-material { display: grid; grid-template-columns: minmax(260px, 1fr) minmax(150px, 190px) auto; align-items: end; gap: 12px; padding: 14px; border: 1px solid var(--line); border-radius: 12px; background: var(--surface-soft); }
    .reposicion-material .form-group { margin: 0; }
    .reposicion-material small { display: block; margin-top: 4px; color: var(--muted); }
    .reposicion-quitar { margin-bottom: 1px; }
    .reposicion-error { min-height: 20px; margin-top: 10px; }
    .reposicion-error-general { display: block; margin: 10px 0; }
    .reposicion-solicitud, .reposicion-aprobaciones { display: grid; gap: 3px; min-width: 170px; }
    .reposicion-solicitud p, .reposicion-motivo { margin: 5px 0 0; color: var(--muted); font-size: 12px; }
    .reposicion-solicitud small, .reposicion-aprobaciones small { color: var(--muted); }
    .reposicion-detalles { display: grid; gap: 8px; min-width: 230px; }
    .reposicion-detalle { display: grid; gap: 2px; padding-bottom: 8px; border-bottom: 1px solid var(--line); }
    .reposicion-detalle:last-child { padding-bottom: 0; border-bottom: 0; }
    .reposicion-detalle small, .reposicion-detalle span { color: var(--muted); font-size: 11px; }
    .reposicion-aprobaciones span { font-size: 12px; }
    .reposicion-acciones { display: grid; gap: 8px; min-width: 190px; }
    .reposicion-acciones form { display: grid; gap: 8px; }
    .reposicion-accion-desplegable { padding: 9px; border: 1px solid var(--line); border-radius: 9px; background: var(--surface-soft); }
    .reposicion-accion-desplegable summary { cursor: pointer; font-size: 12px; font-weight: 700; }
    .reposicion-accion-desplegable form { margin-top: 10px; }
    .reposicion-sin-accion { color: var(--muted); font-size: 12px; }
    @media(max-width: 720px) {
        .reposicion-material { grid-template-columns: 1fr; }
        .reposicion-materiales-heading { align-items: stretch; flex-direction: column; }
        .reposicion-quitar { justify-self: start; }
    }
</style>
@endpush

@push('scripts')
<script>
(() => {
    'use strict';

    const filas = document.getElementById('reposicion-filas');
    const paginacion = document.getElementById('reposicion-paginacion');
    const estado = document.getElementById('reposicion-estado');
    const errorGeneral = document.getElementById('reposicion-error');
    const modal = document.getElementById('modalReposicionInsumos');
    const formulario = document.getElementById('formReposicionInsumos');
    const materiales = document.getElementById('reposicion-materiales');
    const template = document.getElementById('reposicion-material-template');
    const errorModal = document.getElementById('reposicion-modal-error');
    const botonAbrir = document.getElementById('btnReposicionInsumos');
    let carga = null;
    let ultimoUrl = @json(route('insumos.reposiciones-tabla'));

    const mensajeError = (resultado) => Object.values(resultado.errors || {}).flat().join(' ')
        || resultado.message || 'No se pudo completar la operación.';

    async function cargar(url = ultimoUrl) {
        if (!filas || !paginacion) return;
        carga?.abort();
        carga = new AbortController();
        try {
            const respuesta = await fetch(url, {
                signal: carga.signal,
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            const datos = await respuesta.json();
            if (!respuesta.ok) throw new Error(datos.message || 'No se pudo actualizar la lista.');
            filas.innerHTML = datos.filas;
            paginacion.innerHTML = datos.paginacion;
            document.getElementById('reposicion-total').textContent = `${datos.total} solicitudes`;
            ultimoUrl = url;
            errorGeneral.textContent = '';
        } catch (error) {
            if (error.name !== 'AbortError') errorGeneral.textContent = error.message;
        }
    }

    function agregarMaterial() {
        if (!materiales || !template) return;
        materiales.append(template.content.cloneNode(true));
        actualizarBotonesQuitar();
    }

    function actualizarBotonesQuitar() {
        const bloques = [...(materiales?.querySelectorAll('[data-material]') || [])];
        bloques.forEach((bloque) => {
            bloque.querySelector('[data-quitar]').disabled = bloques.length === 1;
        });
    }

    function limpiarFormulario() {
        formulario?.reset();
        if (materiales) materiales.replaceChildren();
        if (errorModal) errorModal.textContent = '';
        agregarMaterial();
    }

    function abrirModal() {
        if (!modal || botonAbrir?.disabled) return;
        limpiarFormulario();
        modal.classList.add('open');
        document.body.classList.add('modal-open');
        setTimeout(() => document.getElementById('reposicion-justificacion')?.focus(), 80);
    }

    function cerrarModal() {
        modal?.classList.remove('open');
        document.body.classList.remove('modal-open');
    }

    botonAbrir?.addEventListener('click', abrirModal);
    document.getElementById('reposicion-agregar')?.addEventListener('click', agregarMaterial);

    modal?.addEventListener('click', (evento) => {
        if (evento.target === modal || evento.target.closest('[data-reposicion-cerrar]')) cerrarModal();
    });
    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && modal?.classList.contains('open')) cerrarModal();
    });

    materiales?.addEventListener('click', (evento) => {
        const quitar = evento.target.closest('[data-quitar]');
        if (!quitar || quitar.disabled) return;
        quitar.closest('[data-material]').remove();
        actualizarBotonesQuitar();
    });
    materiales?.addEventListener('change', (evento) => {
        const select = evento.target.closest('[data-insumo]');
        if (!select) return;
        const opcion = select.selectedOptions[0];
        const resumen = select.closest('[data-material]').querySelector('[data-stock-resumen]');
        resumen.textContent = opcion?.value
            ? `Disponible: ${opcion.dataset.stock} ${opcion.dataset.unidad || ''} · mínimo: ${opcion.dataset.minimo}`
            : 'Seleccione el material para consultar su stock.';
    });

    formulario?.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        errorModal.textContent = '';
        const bloques = [...materiales.querySelectorAll('[data-material]')];
        const ids = bloques.map((bloque) => bloque.querySelector('[data-insumo]').value).filter(Boolean);
        if (!bloques.length || ids.length !== bloques.length) {
            errorModal.textContent = 'Seleccione todos los materiales solicitados.';
            return;
        }
        if (new Set(ids).size !== ids.length) {
            errorModal.textContent = 'No puede repetir un insumo en la misma solicitud.';
            return;
        }

        const boton = evento.submitter;
        boton.disabled = true;
        const datos = new FormData(formulario);
        bloques.forEach((bloque, indice) => {
            datos.append(`detalles[${indice}][insumo_id]`, bloque.querySelector('[data-insumo]').value);
            datos.append(`detalles[${indice}][cantidad_solicitada]`, bloque.querySelector('[data-cantidad]').value);
        });
        try {
            const respuesta = await fetch(formulario.action, {
                method: 'POST', body: datos,
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            const resultado = await respuesta.json();
            if (!respuesta.ok) throw new Error(mensajeError(resultado));
            const selectores = [
                ...document.querySelectorAll('[data-insumo]'),
                ...(template?.content.querySelectorAll('[data-insumo]') || []),
            ];
            ids.forEach((id) => {
                selectores.forEach((select) => select.querySelector(`option[value="${CSS.escape(id)}"]`)?.remove());
            });
            const disponibles = template?.content.querySelectorAll('[data-insumo] option[value]:not([value=""])').length || 0;
            const contadorDisponibles = document.getElementById('reposicion-disponibles');
            if (contadorDisponibles) contadorDisponibles.textContent = `${disponibles} insumo(s) requieren reposición`;
            if (botonAbrir) {
                botonAbrir.disabled = disponibles === 0;
                botonAbrir.title = disponibles === 0
                    ? 'No hay insumos pendientes de reposición'
                    : 'Crear solicitud de reposición';
            }
            cerrarModal();
            window.mostrarToast?.('success', resultado.message);
            await cargar();
        } catch (error) {
            errorModal.textContent = error.message;
        } finally {
            boton.disabled = false;
        }
    });

    estado?.addEventListener('change', () => {
        const url = new URL(@json(route('insumos.reposiciones-tabla')), window.location.origin);
        if (estado.value) url.searchParams.set('estado', estado.value);
        cargar(url.toString());
    });
    paginacion?.addEventListener('click', (evento) => {
        const enlace = evento.target.closest('a[href]');
        if (!enlace) return;
        evento.preventDefault();
        const origen = new URL(enlace.href);
        const url = new URL(@json(route('insumos.reposiciones-tabla')), window.location.origin);
        url.searchParams.set('page', origen.searchParams.get('reposiciones_page') || origen.searchParams.get('page') || '1');
        if (estado?.value) url.searchParams.set('estado', estado.value);
        cargar(url.toString());
    });

    document.addEventListener('submit', async (evento) => {
        const revision = evento.target.closest('[data-reposicion-form]');
        if (!revision || revision === formulario) return;
        evento.preventDefault();
        const boton = evento.submitter;
        if (boton) boton.disabled = true;
        errorGeneral.textContent = '';
        try {
            const respuesta = await fetch(revision.action, {
                method: 'POST', body: new FormData(revision),
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            const resultado = await respuesta.json();
            if (!respuesta.ok) throw new Error(mensajeError(resultado));
            window.mostrarToast?.('success', resultado.message);
            await cargar();
            window.InsumosLista?.cargar();
        } catch (error) {
            errorGeneral.textContent = error.message;
        } finally {
            if (boton) boton.disabled = false;
        }
    });

    if (materiales && !materiales.children.length) agregarMaterial();
})();
</script>
@endpush
