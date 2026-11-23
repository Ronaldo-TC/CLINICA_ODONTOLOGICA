<div class="seguimiento-summary">
    <div class="seguimiento-summary__item"><span class="seguimiento-summary__label">Historia</span><span class="seguimiento-summary__value">#{{ $registro->id }}</span></div>
    <div class="seguimiento-summary__item"><span class="seguimiento-summary__label">Paciente</span><span class="seguimiento-summary__value">{{ $registro->paciente?->nombre_completo }}</span></div>
    <div class="seguimiento-summary__item"><span class="seguimiento-summary__label">Archivos</span><span class="seguimiento-summary__value">{{ $registro->archivos->count() }}</span></div>
    <div class="seguimiento-summary__item"><span class="seguimiento-summary__label">Estado</span><span class="seguimiento-summary__value">{{ $cerrada ? 'Solo consulta' : 'Disponible' }}</span></div>
</div>

@if($cerrada)
    <div class="alert alert-warning">La historia est&aacute; cerrada. Los archivos permanecen disponibles para consulta.</div>
@endif

@include('historias.partials.seguimiento.atajos', ['seccionActual' => 'archivos'])

@if($puedeEditarArchivos)
    <details class="seguimiento-compose">
        <summary>+ Adjuntar un nuevo archivo</summary>
        <form action="{{ route('historias.archivos.subir', $registro->id) }}" method="POST" enctype="multipart/form-data" class="form-grid seguimiento-upload-form" data-seguimiento-form>
            @csrf
            <div class="form-group form-grid-full file-upload" data-file-upload data-max-files="1" data-max-size="10485760" data-empty-label="Ning&uacute;n archivo seleccionado">
                <label id="seguimiento-archivo-label-{{ $registro->id }}" for="seguimiento-archivo-{{ $registro->id }}">Documento cl&iacute;nico</label>
                <input id="seguimiento-archivo-{{ $registro->id }}" name="archivo" type="file" class="file-dropzone__input" accept=".pdf,.jpg,.jpeg,.png" required data-file-input>
                <div class="file-dropzone" data-file-dropzone role="button" tabindex="0" aria-labelledby="seguimiento-archivo-label-{{ $registro->id }} seguimiento-archivo-titulo-{{ $registro->id }}" aria-describedby="seguimiento-archivo-ayuda-{{ $registro->id }} seguimiento-archivo-estado-{{ $registro->id }}">
                    <span class="file-dropzone__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 16V4" />
                            <path d="m7 9 5-5 5 5" />
                            <path d="M20 15v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-4" />
                        </svg>
                    </span>
                    <span class="file-dropzone__copy">
                        <strong id="seguimiento-archivo-titulo-{{ $registro->id }}">Arrastra el archivo hasta aqu&iacute;</strong>
                        <span>o haz clic para buscarlo en tu equipo</span>
                    </span>
                    <span class="file-dropzone__action">Seleccionar archivo</span>
                </div>
                <p id="seguimiento-archivo-estado-{{ $registro->id }}" class="file-dropzone__status" data-file-status role="status" aria-live="polite">Ning&uacute;n archivo seleccionado</p>
                <ul class="file-dropzone__list" data-file-list hidden></ul>
                <small id="seguimiento-archivo-ayuda-{{ $registro->id }}">Formatos admitidos: PDF, JPG y PNG. M&aacute;ximo 10 MB.</small>
            </div>
            <div class="seguimiento-upload-form__actions"><button type="submit" class="btn btn-primary">Subir archivo</button></div>
        </form>
    </details>
@endif

<div class="table-wrap seguimiento-table-wrap">
    <table class="seguimiento-table">
        <thead>
            <tr>
                <th>Archivo</th>
                <th>Formato</th>
                <th>Tama&ntilde;o</th>
                <th>Fecha</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse($registro->archivos as $archivo)
                <tr>
                    <td>
                        <div class="seguimiento-file">
                            <span class="seguimiento-file__preview">
                                @if(in_array($archivo->extension, ['jpg', 'jpeg', 'png'], true))
                                    <img src="{{ route('historias.archivos.descargar', ['id' => $registro->id, 'archivo' => $archivo->id]) }}" alt="" loading="lazy">
                                @else
                                    PDF
                                @endif
                            </span>
                            <span>
                                <span class="seguimiento-table__primary">{{ $archivo->nombre_original }}</span>
                                <span class="seguimiento-table__secondary">Documento #{{ $archivo->id }}</span>
                            </span>
                        </div>
                    </td>
                    <td><span class="badge badge-muted">{{ strtoupper($archivo->extension) }}</span></td>
                    <td class="table-value">
                        @if($archivo->tamano_bytes >= 1048576)
                            {{ number_format($archivo->tamano_bytes / 1048576, 2) }} MB
                        @elseif($archivo->tamano_bytes >= 1024)
                            {{ number_format($archivo->tamano_bytes / 1024, 1) }} KB
                        @else
                            {{ $archivo->tamano_bytes }} B
                        @endif
                    </td>
                    <td>{{ $archivo->created_at?->format('d/m/Y H:i') }}</td>
                    <td>
                        <div class="seguimiento-actions">
                            <a class="btn btn-sm btn-secondary" href="{{ route('historias.archivos.descargar', ['id' => $registro->id, 'archivo' => $archivo->id]) }}" target="_blank" rel="noopener">Ver</a>
                            @if($puedeEditarArchivos)
                                <form action="{{ route('historias.archivos.eliminar', ['id' => $registro->id, 'archivo' => $archivo->id]) }}" method="POST" data-seguimiento-form data-confirm="&iquest;Eliminar el archivo {{ $archivo->nombre_original }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="seguimiento-empty-cell">Esta historia no tiene archivos adjuntos.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
