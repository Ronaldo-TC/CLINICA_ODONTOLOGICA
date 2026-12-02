<form method="GET" action="{{ url()->current() }}" class="student-patient-filters" data-estudiante-filtros>
    <div class="form-group">
        <label for="buscar">Buscar paciente</label>
        <div class="student-patient-search">
            <x-icono nombre="ver" />
            <input id="buscar" name="buscar" class="form-control" value="{{ request('buscar') }}" placeholder="Nombre, apellido o número de CI" maxlength="255">
        </div>
    </div>
    @if($mostrarClinica ?? true)
        <div class="form-group">
            <label for="clinica_id">Especialidad</label>
            <select id="clinica_id" name="clinica_id" class="form-control">
                <option value="">Todas mis especialidades</option>
                @foreach($clinicas as $clinica)
                    <option value="{{ $clinica->id }}" @selected(request('clinica_id') == $clinica->id)>{{ $clinica->especialidad }}</option>
                @endforeach
            </select>
        </div>
    @endif
    <div class="form-group student-patient-filters__actions">
        <label>Acciones</label>
        <div class="actions">
            <button class="btn btn-primary"><x-icono nombre="ver" /> Filtrar</button>
            <button type="reset" class="btn btn-secondary">Limpiar</button>
        </div>
    </div>
</form>
<p class="student-patient-filter-status" data-estudiante-status role="status" aria-live="polite"></p>
@pushOnce('scripts', 'estudiante-pacientes')
    <script src="{{ asset('js/estudiante-pacientes.js') }}" defer></script>
@endPushOnce
