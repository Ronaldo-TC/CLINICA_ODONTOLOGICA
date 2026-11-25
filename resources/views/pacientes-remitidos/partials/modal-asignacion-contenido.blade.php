<form method="POST"
    action="{{ $rutaAsignar }}"
    class="modal-asignacion-form"
    id="formAsignacionRemision">
    @csrf

    <div class="modal-body">
        <div class="modal-asignacion-resumen" aria-label="Datos de la remisión">
            <div class="modal-asignacion-resumen-item">
                <span class="modal-asignacion-resumen-icono" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <path d="M20 21a8 8 0 0 0-16 0" />
                        <circle cx="12" cy="7" r="4" />
                    </svg>
                </span>
                <span class="modal-asignacion-resumen-dato">
                    <span>Paciente</span>
                    <strong>{{ $registro->paciente?->nombre_completo ?? '—' }}</strong>
                    <small class="text-muted">CI: {{ $registro->paciente?->ci ?? '—' }}</small>
                </span>
            </div>

            <div class="modal-asignacion-resumen-item">
                <span class="modal-asignacion-resumen-icono" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6M9 9h.01M15 9h.01" />
                    </svg>
                </span>
                <span class="modal-asignacion-resumen-dato">
                    <span>Especialidad destino</span>
                    <span class="badge badge-info">{{ $registro->clinica?->especialidad ?? '—' }}</span>
                </span>
            </div>
        </div>

        <div class="alert alert-info modal-asignacion-ayuda">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="12" r="9" />
                <path d="M12 11v5M12 8h.01" />
            </svg>
            <span>Al confirmar, la historia clínica se creará y autorizará automáticamente.</span>
        </div>

        <div class="alert alert-danger" data-asignacion-error role="alert" hidden></div>

        <div class="modal-asignacion-pasos">
            <section class="modal-asignacion-paso" aria-labelledby="modal-asignacion-paso-estudiante">
                <div class="modal-asignacion-paso-cabecera">
                    <span class="modal-asignacion-paso-numero" aria-hidden="true">1</span>
                    <div>
                        <h4 id="modal-asignacion-paso-estudiante">Seleccionar estudiante</h4>
                        <p>Busque por nombre completo o número de CI.</p>
                    </div>
                </div>

                <div class="form-group modal-asignacion-busqueda">
                    <label for="modal-buscar-estudiante">
                        Buscar estudiante por CI o nombre <span class="req">*</span>
                    </label>

                    <div class="autocomplete-wrap" data-estudiante-buscador>
                        <input type="hidden" name="estudiante_id" data-estudiante-id>
                        <svg class="modal-asignacion-busqueda-icono" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-4-4" />
                        </svg>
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
            </section>

            <section class="modal-asignacion-paso" aria-labelledby="modal-asignacion-paso-docente">
                <div class="modal-asignacion-paso-cabecera">
                    <span class="modal-asignacion-paso-numero" aria-hidden="true">2</span>
                    <div>
                        <h4 id="modal-asignacion-paso-docente">Docente responsable</h4>
                        <p>Confirme quién supervisará la atención.</p>
                    </div>
                </div>

                <div class="form-group modal-asignacion-responsable">
                    @if ($docenteActual)
                        <label>Responsable asignado</label>
                        <div class="modal-asignacion-responsable-dato">
                            <span class="modal-asignacion-responsable-avatar" aria-hidden="true">
                                {{ mb_substr($docenteActual->nombre_completo, 0, 1) }}
                            </span>
                            <div>
                                <strong>{{ $docenteActual->nombre_completo }}</strong>
                                <small class="text-muted">La atención quedará a su cargo.</small>
                            </div>
                        </div>
                    @else
                        <label for="modal-asignacion-docente">
                            Seleccionar docente <span class="req">*</span>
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
            </section>
        </div>
    </div>

    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-asignacion-close>Cancelar</button>
        <button type="submit" class="btn btn-primary" data-asignacion-submit>
            Asignar, crear y autorizar historia
        </button>
    </div>
</form>
