import assert from 'node:assert/strict';
import { test } from 'node:test';
import * as THREE from 'three';
import { aplicarAccesoriosModelo } from '../public/js/odontograma/admision.js';
import { describirPieza, leerJson } from '../resources/js/odontograma-ficha-3d.js';

test('el visor interpreta únicamente objetos JSON válidos', () => {
    assert.deepEqual(leerJson('{"16":{"o":"caries"}}'), { 16: { o: 'caries' } });
    assert.deepEqual(leerJson('texto inválido'), {});
    assert.deepEqual(leerJson('["dato"]'), {});
});

test('el visor 3D representa los accesorios guardados en la ficha', () => {
    const modelo = new THREE.Group();
    const diente = new THREE.Group();
    diente.visible = false;
    modelo.add(diente);

    const tipos = ['crown', 'implant', 'post', 'bracket', 'supernumerary'];
    tipos.forEach((tipo, indice) => {
        const anclaje = new THREE.Object3D();
        anclaje.userData.anchor = tipo;
        anclaje.position.set(indice, 0, 0);
        diente.add(anclaje);
    });

    const plantillas = new Map(tipos.map(tipo => {
        const plantilla = new THREE.Group();
        plantilla.add(new THREE.Mesh(
            new THREE.BoxGeometry(1, 1, 1),
            new THREE.MeshStandardMaterial({ color: '#ffffff' }),
        ));

        return [tipo, plantilla];
    }));
    const indice = {
        dientes: new Map([['16', diente]]),
        accesorios: plantillas,
    };
    const datos = {
        16: {
            marcas: [
                { estado: 'corona', color: 'rojo' },
                { estado: 'corona_temporal', color: 'azul' },
                { estado: 'implante', color: 'azul' },
                { estado: 'perno', color: 'rojo' },
                { estado: 'poste', color: 'azul' },
                { estado: 'ortodoncia_fija', color: 'rojo' },
                { estado: 'supernumerario', color: 'azul' },
            ],
        },
    };

    const instancias = aplicarAccesoriosModelo(indice, datos);

    assert.deepEqual([...instancias.keys()], [
        '16:corona',
        '16:corona_temporal',
        '16:implante',
        '16:perno',
        '16:poste',
        '16:ortodoncia_fija',
        '16:supernumerario',
    ]);
    assert.equal(instancias.get('16:implante').visible, true);
    assert.equal(instancias.get('16:perno').visible, false);
    assert.equal(instancias.get('16:poste').visible, false);
});

test('el detalle 3D describe caras y marcas con sus etiquetas clínicas', () => {
    const datos = {
        16: {
            o: 'caries',
            marcas: [{ estado: 'corona', color: 'azul' }],
        },
    };
    const catalogo = {
        caries: { etiqueta: 'Caries' },
        corona: { etiqueta: 'Corona' },
    };

    assert.equal(describirPieza('16', datos, catalogo), 'Pieza 16 · Oclusal / incisal: Caries · Corona (azul)');
    assert.equal(describirPieza('17', datos, catalogo), 'Pieza 17 · Sin condiciones registradas.');
});
