@extends('layouts.app')

@section('title', 'Asignar paciente remitido')

@section('content')
<div class="card">
    <div class="card-header">
        <h2>Asignar atención · Remisión #{{ $registro->id }}</h2>
    </div>

    <div class="card-body">
        {{-- ============================================================
             RESUMEN DE LA REMISIÓN
             ============================================================ --}}
        <div class="form-grid form-grid--spaced">
            <div class="form-group">
                <label>Paciente</label>
                <strong>{{ $registro->paciente?->nombre_completo ?? '—' }}</strong>
                <small class="text-muted">CI: {{ $registro->paciente?->ci ?? '—' }}</small>
            </div>

            <div class="form-group">
                <label>Especialidad destino</label>
                <span class="badge badge-info">{{ $registro->clinica?->especialidad ?? '—' }}</span>
            </div>
        </div>

        <div class="alert alert-info mb-20">
            Al asignar al estudiante se creará y autorizará automáticamente la historia clínica de esta especialidad.
        </div>

        @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif

        {{-- ============================================================
             FORMULARIO DE ASIGNACIÓN
             ============================================================ --}}
        <form method="POST"
            action="{{ route('pacientes-remitidos.asignar', $registro->id) }}"
            class="form-grid"
            id="asignacion-form">
            @csrf

            {{-- ---------- Buscador de estudiante ---------- --}}
            <div class="form-group" id="estudiante-buscador">
                <label for="buscar-estudiante">
                    Buscar estudiante por CI o nombre <span class="req">*</span>
                </label>

                <div class="autocomplete" id="estudiante-autocomplete">
                    <input
                        id="buscar-estudiante"
                        type="search"
                        class="form-control"
                        placeholder="Escriba el CI o el nombre..."
                        required
                        autocomplete="off"
                        role="combobox"
                        aria-expanded="false"
                        aria-controls="resultados-estudiantes"
                        aria-autocomplete="list">

                    {{-- Ventana flotante de resultados --}}
                    <div id="resultados-estudiantes"
                        class="autocomplete-panel"
                        role="listbox"
                        aria-label="Resultados de estudiantes"
                        hidden>
                        <div class="autocomplete-empty" data-empty hidden>
                            No se encontraron estudiantes con ese CI o nombre.
                        </div>

                        @foreach ($personas as $persona)
                        @if ($persona->hasAnyRole(['estudiante', 'interno']))
                        <button
                            type="button"
                            class="autocomplete-option"
                            role="option"
                            aria-selected="false"
                            data-estudiante-opcion
                            data-estudiante-id="{{ $persona->id }}"
                            data-estudiante-busqueda="{{ $persona->ci }} {{ $persona->nombre_completo }}"
                            data-estudiante-etiqueta="{{ $persona->nombre_completo }} · CI {{ $persona->ci }}"
                            hidden>
                            <span class="autocomplete-avatar">
                                {{ mb_substr($persona->nombre_completo, 0, 1) }}
                            </span>
                            <span class="autocomplete-info">
                                <span class="autocomplete-name">{{ $persona->nombre_completo }}</span>
                                <span class="autocomplete-meta">CI {{ $persona->ci }}</span>
                            </span>
                        </button>
                        @endif
                        @endforeach
                    </div>
                </div>

                <small class="text-muted">
                    Escriba para filtrar los estudiantes de esta especialidad.
                </small>
            </div>

            {{-- ---------- Estudiante seleccionado ---------- --}}
            <div class="form-group">
                <input type="hidden"
                    id="asignacion-estudiante"
                    name="estudiante_id"
                    value="{{ old('estudiante_id') }}">

                <div id="estudiante-seleccionado"
                    class="estudiante-seleccionado"
                    role="status"
                    hidden>
                    <span class="estudiante-seleccionado-avatar" id="estudiante-seleccionado-avatar"></span>
                    <span class="estudiante-seleccionado-info">
                        <span class="estudiante-seleccionado-label">Estudiante asignado</span>
                        <span class="estudiante-seleccionado-nombre" id="estudiante-seleccionado-texto"></span>
                    </span>
                    <button type="button"
                        id="cambiar-estudiante"
                        class="btn btn-sm btn-secondary">
                        Cambiar
                    </button>
                </div>

                <small class="text-muted">
                    Solo aparecen estudiantes e internos habilitados en esta especialidad.
                </small>

                @error('estudiante_id')
                <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            {{-- ---------- Docente responsable ---------- --}}
            <div class="form-group">
                @if ($docenteActual)
                <label>Docente responsable</label>
                <strong>{{ $docenteActual->nombre_completo }}</strong>
                <small class="text-muted">La atención quedará a su cargo.</small>
                @else
                <label for="asignacion-docente">
                    Docente responsable <span class="req">*</span>
                </label>
                <select id="asignacion-docente"
                    name="docente_id"
                    class="form-control"
                    required>
                    <option value="">Seleccione un docente...</option>
                    @foreach ($personas as $persona)
                    @if ($persona->hasAnyRole(['docente', 'jefe-catedra']))
                    <option value="{{ $persona->id }}"
                        @selected((string) old('docente_id')===(string) $persona->id)>
                        {{ $persona->nombre_completo }}
                    </option>
                    @endif
                    @endforeach
                </select>
                @endif

                @error('docente_id')
                <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            {{-- ---------- Acciones ---------- --}}
            <div class="actions actions--full">
                <button type="submit" class="btn btn-primary">
                    Asignar, crear y autorizar historia
                </button>
                <a class="btn btn-secondary"
                    href="{{ route('pacientes-remitidos.index') }}">
                    Volver a pacientes remitidos
                </a>
            </div>
        </form>
    </div>
</div>
@endsection

{{-- ============================================================
     ESTILOS
     ============================================================ --}}
{{-- ============================================================
     SCRIPT
     ============================================================ --}}
@push('scripts')
<script>
    (() => {
        'use strict';

        // ----------------------------------------------------------
        // Referencias DOM
        // ----------------------------------------------------------
        const searchInput = document.getElementById('buscar-estudiante');
        const studentIdInput = document.getElementById('asignacion-estudiante');
        const resultsContainer = document.getElementById('resultados-estudiantes');
        const emptyMessage = resultsContainer?.querySelector('[data-empty]');
        const selectedStudent = document.getElementById('estudiante-seleccionado');
        const selectedStudentText = document.getElementById('estudiante-seleccionado-texto');
        const selectedStudentAvatar = document.getElementById('estudiante-seleccionado-avatar');
        const changeStudentButton = document.getElementById('cambiar-estudiante');
        const studentSearchGroup = document.getElementById('estudiante-buscador');
        const assignmentForm = document.getElementById('asignacion-form');

        if (!searchInput || !studentIdInput || !resultsContainer || !selectedStudent ||
            !selectedStudentText || !changeStudentButton || !studentSearchGroup ||
            !assignmentForm) return;

        // ----------------------------------------------------------
        // Estado
        // ----------------------------------------------------------
        const studentOptions = Array.from(
            resultsContainer.querySelectorAll('[data-estudiante-opcion]')
        );

        let activeIndex = -1; // navegación con teclado

        // ----------------------------------------------------------
        // Utilidades
        // ----------------------------------------------------------
        const normalize = (value) =>
            value
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLocaleLowerCase();

        const visibleOptions = () =>
            studentOptions.filter((o) => !o.hidden);

        const openPanel = () => {
            resultsContainer.hidden = false;
            searchInput.setAttribute('aria-expanded', 'true');
        };

        const closePanel = () => {
            resultsContainer.hidden = true;
            searchInput.setAttribute('aria-expanded', 'false');
            activeIndex = -1;
            studentOptions.forEach((o) => o.setAttribute('aria-selected', 'false'));
        };

        // ----------------------------------------------------------
        // Filtrado
        // ----------------------------------------------------------
        const filterStudents = () => {
            const terms = normalize(searchInput.value).trim().split(/\s+/).filter(Boolean);
            let matches = 0;

            studentOptions.forEach((option) => {
                const searchable = normalize(
                    option.dataset.estudianteBusqueda || option.textContent
                );
                const isMatch = terms.length === 0 || terms.every((t) => searchable.includes(t));

                option.hidden = !isMatch;
                if (isMatch) matches++;
            });

            // Mensaje de "sin resultados"
            if (emptyMessage) emptyMessage.hidden = matches > 0;

            // Solo abrir el panel si el input tiene foco
            if (document.activeElement === searchInput) {
                openPanel();
            }
        };

        // ----------------------------------------------------------
        // Navegación con teclado
        // ----------------------------------------------------------
        const moveActive = (direction) => {
            const options = visibleOptions();
            if (options.length === 0) return;

            activeIndex = (activeIndex + direction + options.length) % options.length;

            options.forEach((o) => o.setAttribute('aria-selected', 'false'));
            const current = options[activeIndex];
            current.setAttribute('aria-selected', 'true');
            current.scrollIntoView({
                block: 'nearest'
            });
        };

        // ----------------------------------------------------------
        // Selección / limpieza
        // ----------------------------------------------------------
        const clearStudentSelection = () => {
            studentIdInput.value = '';
            selectedStudent.hidden = true;
            studentSearchGroup.hidden = false;
            searchInput.required = true;
            searchInput.setCustomValidity('');
            searchInput.value = '';
            searchInput.focus();
        };

        const selectStudent = (option) => {
            studentOptions.forEach((o) => o.setAttribute('aria-selected', 'false'));
            option.setAttribute('aria-selected', 'true');

            studentIdInput.value = option.dataset.estudianteId;
            selectedStudentText.textContent = option.dataset.estudianteEtiqueta;

            // Avatar con inicial
            if (selectedStudentAvatar) {
                selectedStudentAvatar.textContent =
                    (option.dataset.estudianteEtiqueta || '?').trim().charAt(0);
            }

            selectedStudent.hidden = false;
            studentSearchGroup.hidden = true;
            searchInput.required = false;
            searchInput.setCustomValidity('');
            closePanel();
        };

        // ----------------------------------------------------------
        // Eventos
        // ----------------------------------------------------------
        searchInput.addEventListener('input', () => {
            searchInput.setCustomValidity('');
            filterStudents();
        });

        searchInput.addEventListener('focus', () => {
            filterStudents();
            openPanel();
        });

        searchInput.addEventListener('keydown', (e) => {
            switch (e.key) {
                case 'ArrowDown':
                    e.preventDefault();
                    moveActive(1);
                    break;
                case 'ArrowUp':
                    e.preventDefault();
                    moveActive(-1);
                    break;
                case 'Enter': {
                    const options = visibleOptions();
                    if (options.length > 0) {
                        e.preventDefault();
                        const target = activeIndex >= 0 ? options[activeIndex] : options[0];
                        selectStudent(target);
                    }
                    break;
                }
                case 'Escape':
                    closePanel();
                    searchInput.blur();
                    break;
            }
        });

        // Cerrar panel al hacer click fuera
        document.addEventListener('click', (e) => {
            if (!e.target.closest('#estudiante-autocomplete')) {
                closePanel();
            }
        });

        studentOptions.forEach((option) => {
            option.addEventListener('click', () => selectStudent(option));
        });

        changeStudentButton.addEventListener('click', () => {
            clearStudentSelection();
            closePanel();
        });

        assignmentForm.addEventListener('submit', (event) => {
            if (studentIdInput.value) return;

            searchInput.setCustomValidity('Busque y seleccione un estudiante antes de continuar.');
            searchInput.reportValidity();
            event.preventDefault();
        });

        // ----------------------------------------------------------
        // Estado inicial (old() / recarga)
        // ----------------------------------------------------------
        const previousSelection = studentOptions.find(
            (option) => option.dataset.estudianteId === studentIdInput.value
        );

        if (previousSelection) {
            selectStudent(previousSelection);
        } else {
            studentIdInput.value = '';
            studentOptions.forEach((option) => {
                option.setAttribute('aria-selected', 'false');
                option.hidden = true;
            });
            closePanel();
        }
    })();
</script>
@endpush
