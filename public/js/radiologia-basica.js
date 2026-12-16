import { configurarPantallaCompleta } from './visor-pantalla-completa.js';
const root=document.getElementById('visor-radiologia');
if(root){
 const files=JSON.parse(root.dataset.imagenes), imagenes=files.filter(f=>!f.dicom), dicoms=files.filter(f=>f.dicom);
 const el=id=>document.getElementById(id), select=el('dicom-serie'), image=el('radiografia-imagen'), viewport=el('radiografia-viewport'), estado=el('dicom-estado');
 let zoom=1,rot=0,flipX=1,flipY=1,invert=0;
 const brillo=el('radiografia-brillo'),contraste=el('radiografia-contraste');
 root.querySelectorAll('[data-dicom-only], [data-tool]').forEach(c=>c.disabled=true);
 const dibujar=()=>{image.style.transform=`rotate(${rot}deg) scale(${zoom*flipX},${zoom*flipY})`;image.style.filter=`brightness(${brillo.value}%) contrast(${contraste.value}%) invert(${invert})`;};
 const reset=()=>{zoom=1;rot=0;flipX=1;flipY=1;invert=0;brillo.value=100;contraste.value=100;dibujar();};
 const mostrar=()=>{const f=imagenes[select.selectedIndex]; if(!f)return;image.src=f.url;image.alt=f.nombre;viewport.hidden=false;el('dicom-contador').textContent=`Imagen ${select.selectedIndex+1} / ${imagenes.length}`;el('dicom-anterior').disabled=select.selectedIndex===0;el('dicom-siguiente').disabled=select.selectedIndex===imagenes.length-1;reset();};
 imagenes.forEach((f,i)=>select.add(new Option(f.nombre,String(i))));
 estado.textContent='Visor básico JPG/PNG. '+(dicoms.length?'DICOM requiere el visor avanzado local; los archivos se conservan en el estudio.':'No incluye mediciones clínicas.');
 if(!imagenes.length){select.disabled=true;root.querySelectorAll('[data-view-action],[data-image-only],#dicom-anterior,#dicom-siguiente').forEach(c=>c.disabled=true);}else mostrar();
 select.onchange=mostrar;el('dicom-anterior').onclick=()=>{if(select.selectedIndex>0){select.selectedIndex--;mostrar();}};el('dicom-siguiente').onclick=()=>{if(select.selectedIndex<imagenes.length-1){select.selectedIndex++;mostrar();}};
 const acciones={'acercar':()=>zoom=Math.min(5,zoom*1.2),'alejar':()=>zoom=Math.max(.25,zoom/1.2),'girar-izquierda':()=>rot-=90,'girar-derecha':()=>rot+=90,'espejo-horizontal':()=>flipX*=-1,'espejo-vertical':()=>flipY*=-1,'invertir':()=>invert=1-invert,'ajustar':reset,'reset':reset};
 Object.entries(acciones).forEach(([a,fn])=>el('dicom-'+a).onclick=()=>{fn();dibujar();}); brillo.oninput=contraste.oninput=dibujar;
 configurarPantallaCompleta(root,el('dicom-pantalla'),'radiologia-fullscreen');
}
