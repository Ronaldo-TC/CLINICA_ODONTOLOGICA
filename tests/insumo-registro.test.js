import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import test from 'node:test';
import {runInNewContext} from 'node:vm';

const source = readFileSync(new URL('../public/js/insumo-registro.js', import.meta.url), 'utf8');

class Element {
    constructor() {
        this.value = '';
        this.textContent = '';
        this.disabled = false;
        this.required = false;
        this.dataset = {};
        this.style = {};
        this.children = [];
        this.listeners = new Map();
        const classes = new Set();
        this.classList = {
            add: name => classes.add(name),
            remove: name => classes.delete(name),
            contains: name => classes.has(name),
            toggle: (name, force) => force ? classes.add(name) : classes.delete(name),
        };
    }
    addEventListener(name, handler) { this.listeners.set(name, handler); }
    emit(name) { return this.listeners.get(name)?.({target: this, preventDefault() {}}); }
    replaceChildren(...children) { this.children = children; }
    append(...children) { this.children.push(...children); }
    querySelectorAll(selector) {
        const descendants = this.children.flatMap(child => [child, ...child.querySelectorAll('*')]);
        if (selector === '*') return descendants;
        if (selector === 'input') return descendants.filter(child => child.type === 'checkbox');
        if (selector === 'input[name="tratamiento_ids[]"]:checked') {
            return descendants.filter(child => child.name === 'tratamiento_ids[]' && child.checked);
        }
        return [];
    }
    setAttribute(name, value) { this[name] = String(value); }
    removeAttribute(name) { delete this[name]; }
    closest() { return null; }
}

function harness(fetch) {
    const ids = ['formInsumo', 'modalInsumo', 'modalInsumoTitulo', 'formInsumoId', 'formMethod', 'clinica_id', 'insumo-tratamiento-list', 'insumo-tratamientos-actuales', 'btnGuardarInsumo', 'btnGuardarInsumoText', 'formInsumoError', 'formInsumoErrorText', 'btnNuevoInsumo'];
    const elements = Object.fromEntries(ids.map(id => [id, new Element()]));
    const fields = Object.fromEntries(['nombre', 'cantidad_numerica', 'cantidad', 'stock_minimo', '_token'].map(name => [name, new Element()]));
    Object.assign(fields, {clinica_id: elements.clinica_id, _method: elements.formMethod});
    fields._token.value = 'csrf';
    const form = elements.formInsumo;
    form.dataset = {store: '/insumos', update: '/insumos/__INSUMO__', tratamientos: '/insumos/tratamientos-por-clinica/__CLINICA__'};
    form.elements = {namedItem: name => fields[name]};
    form.querySelectorAll = () => [];
    form.querySelector = selector => fields[selector.match(/name="([^"]+)"/)?.[1]];
    form.reset = () => { Object.entries(fields).forEach(([name, element]) => {if (name !== '_token') element.value = '';}); };
    form.reportValidity = () => true;
    const window = {dispatchEvent() {}, InsumosLista: {toast() {}}};
    runInNewContext(source, {
        document: {getElementById: id => elements[id], createElement: () => new Element(), addEventListener() {}, body: new Element()},
        window, fetch,
        Event: class {constructor(type) {this.type = type;}},
        FormData: class extends Map {
            constructor() {
                super(Object.entries(fields).filter(([, field]) => !field.disabled).map(([name, field]) => [name, field.value]));
                const selected = elements['insumo-tratamiento-list'].querySelectorAll('input[name="tratamiento_ids[]"]:checked');
                if (selected[0]) this.set('tratamiento_ids[]', String(selected[0].value));
            }
        },
    });
    return {elements, form, fields, window};
}

function response(id = 11, nombre = 'Tratamiento') {
    return {ok: true, json: async () => [{id, nombre}]};
}

test('crear carga tratamientos de la clínica y envía los campos del registro sin costos', async () => {
    let requestedUrl;
    let submitted;
    const ui = harness(async (url, options) => {
        if (options.method) {
            submitted = options.body;
            return {ok: true, json: async () => ({success: true})};
        }
        requestedUrl = url;
        return response();
    });
    ui.elements.btnNuevoInsumo.emit('click');
    assert.equal(ui.elements.btnGuardarInsumo.disabled, true);
    ui.fields.clinica_id.value = '3';
    await ui.fields.clinica_id.emit('change');
    assert.equal(requestedUrl, '/insumos/tratamientos-por-clinica/3');
    const checkbox = ui.elements['insumo-tratamiento-list'].querySelectorAll('input')[0];
    assert.equal(String(checkbox.value), '11');
    checkbox.checked = true;
    ui.elements['insumo-tratamiento-list'].emit('change');
    for (const [name, value] of Object.entries({nombre: 'Resina', cantidad_numerica: '25', cantidad: 'ml', stock_minimo: '3'})) ui.fields[name].value = value;
    await ui.form.emit('submit');
    for (const name of ['clinica_id', 'nombre', 'cantidad_numerica', 'cantidad', 'stock_minimo']) assert.equal(submitted.get(name), ui.fields[name].value);
    assert.equal(submitted.get('tratamiento_ids[]'), '11');
    assert.equal(submitted.has('costo_unitario'), false);
    assert.equal(submitted.has('insumo_tratamiento_id'), false);
    assert.equal(ui.elements.modalInsumo.classList.contains('open'), false);
});

test('cambiar de clínica descarta la respuesta anterior y su tratamiento seleccionado', async () => {
    let resolvePrevious;
    const ui = harness(url => url.endsWith('/3') ? new Promise(resolve => {resolvePrevious = resolve;}) : Promise.resolve(response(22, 'Tratamiento correcto')));
    ui.elements.btnNuevoInsumo.emit('click');
    ui.fields.clinica_id.value = '3';
    const previous = ui.fields.clinica_id.emit('change');
    ui.fields.clinica_id.value = '4';
    await ui.fields.clinica_id.emit('change');
    resolvePrevious(response(11, 'Tratamiento anterior'));
    await previous;
    const checkboxes = ui.elements['insumo-tratamiento-list'].querySelectorAll('input');
    assert.equal(String(checkboxes[0].value), '22');
    assert.equal(checkboxes[0].checked, false);
});

test('editar recibe registro y tratamientos asignados y conserva las medidas del insumo', async () => {
    let submitted;
    const ui = harness(async (_url, options) => {
        if (!options.method) return response();
        submitted = options.body;
        return {ok: true, json: async () => ({success: true})};
    });
    await ui.window.InsumosModal.abrirEdicion({registro: {id: 7, clinica_id: 3, nombre: 'Resina', cantidad_numerica: '25.50', cantidad: 'ml', stock_minimo: '3.00'}, tratamientosAsignados: [{id: 11, nombre: 'Restauración'}]});
    assert.equal(ui.fields.nombre.value, 'Resina');
    assert.equal(ui.fields.cantidad.value, 'ml');
    assert.equal(ui.elements['insumo-tratamiento-list'].querySelectorAll('input')[0].checked, true);
    await ui.form.emit('submit');
    assert.equal(submitted.get('_method'), 'PUT');
    assert.equal(submitted.get('tratamiento_ids[]'), '11');
    assert.equal(submitted.get('cantidad_numerica'), '25.50');
});

test('editar un insumo compartido permite mantener todas sus relaciones', async () => {
    const ui = harness(async () => ({
        ok: true,
        json: async () => [{id: 11, nombre: 'Tratamiento A'}, {id: 12, nombre: 'Tratamiento B'}],
    }));
    await ui.window.InsumosModal.abrirEdicion({registro: {id: 7, clinica_id: 3}, tratamientosAsignados: [{id: 11, nombre: 'Tratamiento A'}, {id: 12, nombre: 'Tratamiento B'}]});
    assert.equal(ui.elements['insumo-tratamiento-list'].querySelectorAll('input').filter(input => input.checked).length, 2);
    assert.equal(ui.elements['insumo-tratamientos-actuales'].textContent, '2 seleccionados');
    assert.equal(ui.elements.btnGuardarInsumo.disabled, false);
});

test('una clínica sin tratamientos no permite registrar un insumo sin relación', async () => {
    const ui = harness(async () => ({ok: true, json: async () => []}));
    ui.elements.btnNuevoInsumo.emit('click');
    ui.fields.clinica_id.value = '3';
    await ui.fields.clinica_id.emit('change');
    assert.equal(ui.elements['insumo-tratamiento-list'].classList.contains('is-disabled'), true);
    assert.equal(ui.elements.btnGuardarInsumo.disabled, true);
    assert.equal(ui.elements['insumo-tratamiento-list'].children[0].textContent, 'Esta clínica no tiene tratamientos registrados.');
});

test('cerrar y volver a crear limpia la selección e invalida las cargas pendientes', async () => {
    let resolvePending;
    const ui = harness(() => new Promise(resolve => {resolvePending = resolve;}));
    ui.elements.btnNuevoInsumo.emit('click');
    ui.fields.clinica_id.value = '3';
    const pending = ui.fields.clinica_id.emit('change');
    await ui.elements.modalInsumo.emit('click');
    ui.elements.btnNuevoInsumo.emit('click');
    resolvePending(response());
    await pending;
    assert.equal(ui.fields.clinica_id.value, '');
    assert.equal(ui.elements['insumo-tratamiento-list'].children.length, 1);
    assert.equal(ui.elements['insumo-tratamiento-list'].classList.contains('is-disabled'), true);
    assert.equal(ui.elements.btnGuardarInsumo.disabled, true);
});
