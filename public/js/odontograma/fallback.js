import { guardarHallazgos } from './api.js';
const root = document.getElementById('odontograma-root');
if (root) {
    const data = JSON.parse(root.dataset.odontoData);
    let revision = data.revision;
    const editable = root.dataset.canEdit === '1';
    const normalizar = datos => Object.entries(datos || {}).flatMap(([pieza, lista]) => lista.map(h => ({ ...h, pieza_dental: pieza })));
    let hallazgos = normalizar(data.hallazgos);
    const zona = document.createElement('section');
    zona.style.cssText = 'padding:20px;overflow:auto;max-height:100%;color:inherit';
    const viewport = document.querySelector('.viewport');
    viewport.replaceChildren(zona);
    const titulo = document.createElement('h2'); titulo.textContent = 'Registro de hallazgos dentales'; zona.append(titulo);
    const aviso = document.createElement('p'); aviso.textContent = 'Vista de lista disponible sin Three.js. No representa una imagen clínica 3D.'; zona.append(aviso);
    const estado = document.createElement('p'); estado.setAttribute('role','status'); zona.append(estado);
    const lista = document.createElement('div'); zona.append(lista);
    const condiciones = ['caries','obturacion','ausente','corona','endodoncia','implante','sellante','fractura','movilidad','bolsa_periodontal','mancha','desgaste','giroversión','diastema','supernumerario'];
    function render() {
        lista.replaceChildren();
        if (!hallazgos.length) { const p = document.createElement('p'); p.textContent = 'Sin hallazgos registrados.'; lista.append(p); }
        hallazgos.forEach((h, i) => {
            const fila = document.createElement('div'); fila.style.cssText = 'display:flex;gap:12px;align-items:center;justify-content:space-between;border-bottom:1px solid #8885;padding:10px 0';
            const texto = document.createElement('span'); texto.textContent = `Pieza ${h.pieza_dental} · ${h.condicion}${h.caras ? ' · '+h.caras : ''}${h.notas ? ' · '+h.notas : ''}`; fila.append(texto);
            if (editable) { const quitar = document.createElement('button'); quitar.type='button'; quitar.className='btn btn-secondary'; quitar.textContent='Quitar'; quitar.onclick=()=>{if(confirm('¿Quitar este hallazgo de la lista?')) {hallazgos.splice(i,1);render();}}; fila.append(quitar); }
            lista.append(fila);
        });
        document.getElementById('listaHallazgos').textContent = `${hallazgos.length} hallazgos en la lista`;
    }
    if (editable) {
        const form = document.createElement('form'); form.style.cssText = 'display:grid;gap:10px;margin:20px 0';
        const campo = (label, control) => { const l=document.createElement('label'); l.textContent=label; l.append(control); form.append(l); };
        const pieza=document.createElement('select'); for (const q of [1,2,3,4,5,6,7,8]) for(let n=1;n<=(q<=4?8:5);n++) pieza.add(new Option(`${q}${n}`,`${q}${n}`)); campo('Pieza FDI ',pieza);
        const condicion=document.createElement('select'); condiciones.forEach(c=>condicion.add(new Option(c,c))); campo('Condición ',condicion);
        const caras=document.createElement('input');caras.pattern='[MODVLP]*';caras.maxLength=6;campo('Caras (M, O, D, V, L, P) ',caras);
        const notas=document.createElement('textarea');notas.maxLength=10000;campo('Notas ',notas);
        const agregar=document.createElement('button');agregar.textContent='Agregar hallazgo';agregar.className='btn btn-primary';form.append(agregar);
        form.onsubmit=e=>{e.preventDefault();hallazgos.push({pieza_dental:pieza.value,condicion:condicion.value,caras:caras.value,notas:notas.value});render();notas.value='';}; zona.append(form);
        const guardar=document.getElementById('btnGuardar'); guardar.disabled=false;
        guardar.onclick=async()=>{guardar.disabled=true;form.querySelectorAll('button,input,select,textarea').forEach(c=>c.disabled=true);lista.querySelectorAll('button').forEach(c=>c.disabled=true);estado.textContent='Guardando…';try {const res=await guardarHallazgos(root.dataset.saveUrl,{revision,hallazgos}); revision=res.data.revision;hallazgos=normalizar(res.data.hallazgos);render();estado.textContent='Hallazgos guardados.';}catch(e){estado.textContent=e.message;}finally{guardar.disabled=false;form.querySelectorAll('button,input,select,textarea').forEach(c=>c.disabled=false);lista.querySelectorAll('button').forEach(c=>c.disabled=false);}};
    }
    document.getElementById('btnReset').hidden=true;
    document.getElementById('loading').classList.add('hidden');document.getElementById('loading').style.display='none';
    render();
}
