<div>
    <!-- Order your soul. Reduce your wants. - Augustine -->
</div>
<div class="modal-backdrop" id="modalDetalleSolicitud">
    <div class="modal modal-lg solicitud-detail-modal" role="dialog" aria-modal="true"
        aria-labelledby="detalleSolicitudTitulo">
        <div class="modal-header">
            <div class="solicitud-detail-title">
                <span class="solicitud-detail-eyebrow">Detalle de solicitud</span>
                <div class="solicitud-detail-title-row">
                    <h3 id="detalleSolicitudTitulo">Solicitud</h3>
                    <span id="detalleSolicitudEstado" class="badge badge-muted">Cargando</span>
                </div>
            </div>
            <button type="button" class="modal-close" data-detalle-close aria-label="Cerrar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </div>

        <div class="modal-body solicitud-detail-body">
            <div id="detalleSolicitudCargando" class="solicitud-detail-loading" role="status">
                <span class="spinner"></span>
                <p>Cargando la solicitud...</p>
            </div>

            <div id="detalleSolicitudError" class="alert alert-danger" style="display:none;" role="alert"></div>

            <div id="detalleSolicitudContenido" style="display:none;">
                <section class="solicitud-detail-grid" aria-label="Datos principales de la solicitud">
                    <article class="solicitud-detail-field">
                        <span>Estudiante</span>
                        <strong id="detalleSolicitudEstudiante">—</strong>
                        <small id="detalleSolicitudEstudianteCi"></small>
                    </article>
                    <article class="solicitud-detail-field">
                        <span>Paciente</span>
                        <strong id="detalleSolicitudPaciente">—</strong>
                        <small id="detalleSolicitudFicha"></small>
                    </article>
                    <article class="solicitud-detail-field">
                        <span>Clínica</span>
                        <strong id="detalleSolicitudClinica">—</strong>
                        <small id="detalleSolicitudTratamiento"></small>
                    </article>
                    <article class="solicitud-detail-field">
                        <span>Atención</span>
                        <strong id="detalleSolicitudPieza">—</strong>
                        <small id="detalleSolicitudFecha"></small>
                    </article>
                </section>

                <section class="solicitud-progress" aria-labelledby="detalleSolicitudProcesoTitulo">
                    <div class="solicitud-detail-section-heading">
                        <div>
                            <span class="solicitud-detail-eyebrow">Seguimiento</span>
                            <h4 id="detalleSolicitudProcesoTitulo">Proceso de la solicitud</h4>
                        </div>
                        <small id="detalleSolicitudSiguientePaso"></small>
                    </div>
                    <div id="detalleSolicitudPasos" class="solicitud-progress-steps"></div>
                </section>

                <div id="detalleSolicitudRechazo" class="alert alert-danger solicitud-rejection" style="display:none;">
                    <strong>Motivo del rechazo</strong>
                    <span id="detalleSolicitudMotivoRechazo"></span>
                </div>

                <section aria-labelledby="detalleSolicitudInsumosTitulo">
                    <div class="solicitud-detail-section-heading">
                        <div>
                            <span class="solicitud-detail-eyebrow">Contenido</span>
                            <h4 id="detalleSolicitudInsumosTitulo">Insumos solicitados</h4>
                        </div>
                        <span id="detalleSolicitudTotalInsumos" class="badge badge-info">0 insumos</span>
                    </div>
                    <div class="table-wrap solicitud-detail-table-wrap">
                        <table class="solicitud-detail-table">
                            <thead>
                                <tr>
                                    <th>Insumo</th>
                                    <th>Solicitado</th>
                                    <th>Entregado</th>
                                    <th>Utilizado</th>
                                    <th>Pendiente</th>
                                    <th>Stock actual</th>
                                </tr>
                            </thead>
                            <tbody id="detalleSolicitudInsumos"></tbody>
                        </table>
                    </div>
                </section>

                <section class="solicitud-detail-responsibles" aria-label="Responsables de la solicitud">
                    <article>
                        <span>Docente responsable</span>
                        <strong id="detalleSolicitudDocente">Pendiente</strong>
                        <small id="detalleSolicitudFechaAutorizacion"></small>
                    </article>
                    <article>
                        <span>Encargado de Insumos</span>
                        <strong id="detalleSolicitudEncargado">Pendiente</strong>
                        <small id="detalleSolicitudFechaAprobacion"></small>
                    </article>
                </section>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-detalle-close>Cerrar</button>
            <a id="detalleSolicitudPagina" class="btn btn-primary" href="#">
                <x-icono nombre="ficha" /> Abrir ficha completa
            </a>
        </div>
    </div>
</div>
