<div class="modal-backdrop" id="modalSolicitudRadiologia">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalSolicitudRadiologiaTitulo">
        <form id="formSolicitudRadiologia" method="POST" action="#">
            @csrf
            <div class="modal-header">
                <h3 id="modalSolicitudRadiologiaTitulo">Solicitar radiología</h3>
                <button type="button" class="modal-close" data-radiologia-cerrar aria-label="Cerrar">×</button>
            </div>
            <div class="modal-body">
                <p>Paciente: <strong id="solicitudRadiologiaPaciente"></strong></p>
                <p style="margin-top:8px;">La solicitud pasará directamente a Caja. Allí se definirá el costo y se registrará el pago antes de realizar el estudio.</p>
                <div class="form-group" style="margin-top:16px;">
                    <label for="solicitudRadiologiaDescripcion">Estudio y motivo <span class="req">*</span></label>
                    <input id="solicitudRadiologiaDescripcion" class="form-control" name="descripcion" maxlength="150" required
                        placeholder="Ej.: Radiografía periapical, pieza 16">
                </div>
                @if($errors->has('paciente'))
                <div class="alert alert-danger" role="alert" style="margin-top:16px;">{{ $errors->first('paciente') }}</div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-radiologia-cerrar>Cancelar</button>
                <button type="submit" class="btn btn-primary">Enviar a Caja</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    (() => {
        'use strict';

        const modal = document.getElementById('modalSolicitudRadiologia');
        const form = document.getElementById('formSolicitudRadiologia');
        const paciente = document.getElementById('solicitudRadiologiaPaciente');
        const descripcion = document.getElementById('solicitudRadiologiaDescripcion');
        const urlBase = @json(route('pacientes.solicitudes-radiologicas.store', '__PACIENTE__'));

        window.PacienteRadiologiaModal = {
            abrir(id, nombre) {
                form.action = urlBase.replace('__PACIENTE__', encodeURIComponent(id));
                paciente.textContent = nombre;
                descripcion.value = '';
                modal.classList.add('open');
                document.body.classList.add('modal-open');
                setTimeout(() => descripcion.focus(), 100);
            },
        };

        const cerrar = () => {
            modal.classList.remove('open');
            document.body.classList.remove('modal-open');
        };

        modal.addEventListener('click', (evento) => {
            if (evento.target.closest('[data-radiologia-cerrar]') || evento.target === modal) {
                cerrar();
            }
        });
        document.addEventListener('keydown', (evento) => {
            if (evento.key === 'Escape' && modal.classList.contains('open')) {
                cerrar();
            }
        });
    })();
</script>
@endpush
