<form method="POST"
    action="{{ $rutaAsignar }}"
    class="modal-asignacion-form"
    id="formAsignacionRemision">
    @csrf

    <div class="modal-body">
        <div class="form-grid modal-asignacion-resumen">
            <div class="form-group modal-asignacion-resumen-item">
                <label>Paciente</label>
                <strong>{{ $registro->paciente?->nombre_completo ?? '—' }}</strong>
                <small class="text-muted">CI: {{ $registro->paciente?->ci ?? '—' }}</small>
            </div>

            <div class="form-group modal-asignacion-resumen-item">
                <label>Especialidad destino</label>
                <span class="badge badge-info">{{ $registro->clinica?->especialidad ?? '—' }}</span>
            </div>
        </div>

        <div class="alert alert-info modal-asignacion-ayuda">
            Al confirmar, la historia clínica se creará y autorizará automáticamente.
        </div>

        <div class="alert alert-danger" data-asignacion-error role="alert" hidden></div>

        <div class="form-grid modal-asignacion-form-fields">
            <div class="form-group modal-asignacion-busqueda">
                <label for="modal-buscar-estudiante">
                    Buscar estudiante por CI o nombre <span class="req">*</span>
                </label>

                <div class="autocomplete-wrap" data-estudiante-buscador>
                    <input type="hidden" name="estudiante_id" data-estudiante-id>
                    <input type="search"
                        id="modal-buscar-estudiante"
                        class="form-control autocomplete-input"
                        placeholder="Ej.: 7845123 o María López"
                        required
                        autocomplete="off"
                        role="combobox"
                        aria-autocomplete="list"
                        aria-expanded="false"
                        aria-controls="modal-resultados-estudiantes"
                        aria-describedby="modal-buscar-estudiante-ayuda"
                        autofocus
                        data-estudiante-busqueda>

                    <div id="modal-resultados-estudiantes"
                        class="autocomplete-dropdown"
                        role="listbox"
                        aria-label="Resultados de estudiantes"
                        data-estudiante-resultados
                        hidden>
                        <div class="autocomplete-item autocomplete-empty" data-estudiante-vacio>
                            Escriba el CI o nombre del estudiante.
                        </div>

                    @foreach ($personas as $persona)
                    @if ($persona->hasAnyRole(['estudiante', 'interno']))
                        <button type="button"
                            class="autocomplete-item"
                            id="modal-estudiante-{{ $persona->id }}"
                            role="option"
                            aria-selected="false"
                            data-estudiante-opcion
                            data-id="{{ $persona->id }}"
                            data-busqueda="{{ $persona->ci }} {{ $persona->nombre_completo }}"
                            data-etiqueta="{{ $persona->nombre_completo }} · CI {{ $persona->ci }}"
                            data-nombre="{{ $persona->nombre_completo }}"
                            data-ci="{{ $persona->ci }}"
                            hidden>
                            <span class="autocomplete-avatar">{{ mb_substr($persona->nombre_completo, 0, 1) }}</span>
                            <span class="autocomplete-info">
                                <span class="autocomplete-name">{{ $persona->nombre_completo }}</span>
                                <span class="autocomplete-meta">CI {{ $persona->ci }}</span>
                            </span>
                        </button>
                    @endif
                    @endforeach
                    </div>
                </div>

                <span class="modal-asignacion-busqueda-meta">
                    <small class="text-muted" id="modal-buscar-estudiante-ayuda">
                        Solo aparecen estudiantes e internos habilitados en esta especialidad.
                    </small>
                    <small class="text-muted" data-estudiante-contador aria-live="polite"></small>
                </span>
                <span class="form-error" data-error-for="estudiante_id"></span>
            </div>

            <div class="modal-asignacion-seleccion" data-estudiante-seleccion role="status" hidden>
                <span class="autocomplete-avatar" data-estudiante-seleccion-avatar aria-hidden="true"></span>
                <span class="autocomplete-info">
                    <span class="modal-asignacion-seleccion-label">Estudiante seleccionado</span>
                    <strong class="autocomplete-name" data-estudiante-seleccion-nombre></strong>
                    <span class="autocomplete-meta" data-estudiante-seleccion-ci></span>
                </span>
                <button type="button" class="btn btn-sm btn-secondary" data-estudiante-cambiar>
                    Cambiar
                </button>
            </div>

            <div class="form-group modal-asignacion-responsable">
                @if ($docenteActual)
                <label>Docente responsable</label>
                <strong>{{ $docenteActual->nombre_completo }}</strong>
                <small class="text-muted">La atención quedará a su cargo.</small>
                @else
                <label for="modal-asignacion-docente">
                    Docente responsable <span class="req">*</span>
                </label>
                <select id="modal-asignacion-docente" name="docente_id" class="form-control" required>
                    <option value="">Seleccione un docente...</option>
                    @foreach ($personas as $persona)
                    @if ($persona->hasAnyRole(['docente', 'jefe-catedra']))
                    <option value="{{ $persona->id }}">{{ $persona->nombre_completo }}</option>
                    @endif
                    @endforeach
                </select>
                @endif
                <span class="form-error" data-error-for="docente_id"></span>
            </div>

        </div>
    </div>

    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-asignacion-close>Cancelar</button>
        <button type="submit" class="btn btn-primary" data-asignacion-submit>
            Asignar, crear y autorizar historia
        </button>
    </div>
</form>
