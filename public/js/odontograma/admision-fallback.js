const aviso = 'El modelo 3D necesita la biblioteca local Three.js. Usa la vista 2D: las marcas y los datos permanecen disponibles.';
const editor = document.getElementById('adm-odontograma-3d');
if (editor) {
    editor.querySelectorAll('button, input, select').forEach(control => control.disabled = true);
    const estado = document.getElementById('adm-3d-status');
    if (estado) estado.textContent = aviso;
    const tab = document.getElementById('adm-odontograma-tab-3d');
    if (tab) { tab.disabled = true; tab.title = aviso; }
}
document.querySelectorAll('[data-ficha-3d-status]').forEach(estado => {
    estado.textContent = aviso;
    const panel = estado.closest('.odontogram-panel');
    const tab3d = panel?.querySelector('[data-ficha-odontograma-tab="3d"]');
    if (tab3d) { tab3d.disabled = true; tab3d.title = aviso; }
    const tab2d = panel?.querySelector('[data-ficha-odontograma-tab="2d"]');
    if (tab2d) { tab2d.setAttribute('aria-selected','true'); tab2d.tabIndex = 0; }
    const panel2d = panel?.querySelector('[data-ficha-odontograma-panel="2d"]');
    if (panel2d) panel2d.hidden = false;
    const panel3d = panel?.querySelector('[data-ficha-odontograma-panel="3d"]');
    if (panel3d) panel3d.hidden = true;
});
