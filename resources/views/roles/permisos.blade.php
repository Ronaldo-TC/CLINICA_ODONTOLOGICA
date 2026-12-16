@extends('layouts.app')

@section('title', "Permisos: {$rol->nombre}")

@section('content')

{{-- ==================== HEADER ==================== --}}
<div class="permissions-page-header">
    <div>
        <h1 class="permissions-page-title">
            Permisos del rol:
            <span class="permissions-role-name">
                {{ $rol->nombre }}
            </span>
        </h1>
        <p class="permissions-page-subtitle">
            {{ $rol->descripcion ?? 'Sin descripción' }}
        </p>
    </div>
    <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <line x1="19" y1="12" x2="5" y2="12" />
            <polyline points="12 19 5 12 12 5" />
        </svg>
        Volver
    </a>
</div>

<form id="formPermisos" method="POST" action="{{ route('admin.roles.permisos.guardar', $rol->id) }}">
    @csrf

    @php
    $porModulo = $permisos->groupBy('modulo');
    @endphp

    {{-- ==================== GRID DE 2 COLUMNAS ==================== --}}
    <div class="permisos-grid">
        @forelse ($porModulo as $modulo => $items)
        @php
        $moduloKey = $modulo ?: '__general__';
        $seleccionadosModulo = $items
        ->filter(fn($p) => in_array((int) $p->id, $permisosAsignados, true))
        ->count();
        @endphp

        <div class="card permisos-card" data-modulo-card="{{ $moduloKey }}">
            <div class="card-header">
                <h2 class="permissions-module-title">
                    {{ $modulo ?: 'General' }}
                    <span class="badge badge-info badge-modulo permissions-module-count"
                        data-modulo="{{ $moduloKey }}">
                        {{ $seleccionadosModulo }} / {{ $items->count() }}
                    </span>
                </h2>
                <div class="permissions-module-actions">
                    <button type="button"
                        class="btn btn-secondary btn-sm js-toggle-modulo"
                        data-modulo="{{ $moduloKey }}"
                        data-checked="1">
                        Todos
                    </button>
                    <button type="button"
                        class="btn btn-secondary btn-sm js-toggle-modulo"
                        data-modulo="{{ $moduloKey }}"
                        data-checked="0">
                        Ninguno
                    </button>
                </div>
            </div>

            <div class="card-body">
                <div class="checkbox-grid" data-modulo="{{ $moduloKey }}">
                    @foreach ($items as $p)
                    <label class="checkbox-item">
                        <input type="checkbox"
                            name="permisos[]"
                            value="{{ $p->id }}"
                            data-modulo="{{ $moduloKey }}"
                            @checked(in_array((int) $p->id, $permisosAsignados, true))>
                        <span>
                            <strong>{{ $p->codigo }}</strong><br>
                            <small class="text-muted">{{ $p->descripcion }}</small>
                        </span>
                    </label>
                    @endforeach
                </div>
            </div>

            {{-- ✅ Botón de guardado por módulo --}}
            <div class="permisos-card-footer">
                <span class="permisos-card-status" data-status-modulo="{{ $moduloKey }}"></span>
                <button type="button"
                    class="btn btn-primary btn-sm js-guardar-modulo"
                    data-modulo="{{ $moduloKey }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z" />
                        <polyline points="17 21 17 13 7 13 7 21" />
                        <polyline points="7 3 7 8 15 8" />
                    </svg>
                    Guardar módulo
                </button>
            </div>
        </div>
        @empty
        <div class="card permisos-card">
            <div class="card-body">
                <div class="empty-state">
                    <p>No hay permisos registrados en el sistema.</p>
                    <p class="permissions-empty-hint">
                        Ejecuta <code>php artisan db:seed --class=CatalogSeeder</code> para sembrar el catálogo.
                    </p>
                </div>
            </div>
        </div>
        @endforelse
    </div>

    {{-- ==================== BARRA STICKY GLOBAL ==================== --}}
    <div class="permissions-sticky">
        <div class="card permissions-sticky-card">
            <div class="card-body permissions-sticky-body">
                <div class="permissions-sticky-summary">
                    <span class="badge badge-info" id="contadorSeleccionados">0 permisos seleccionados</span>
                    <span class="badge badge-warning is-hidden" id="contadorCambios">0 cambios sin guardar</span>
                </div>
                <div class="permissions-sticky-actions">
                    <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary" id="btnGuardarPermisos">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z" />
                            <polyline points="17 21 17 13 7 13 7 21" />
                            <polyline points="7 3 7 8 15 8" />
                        </svg>
                        Guardar todo
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('formPermisos');
        const contador = document.getElementById('contadorSeleccionados');
        const contCambios = document.getElementById('contadorCambios');
        const btnGlobal = document.getElementById('btnGuardarPermisos');

        // Estado "sucio" por módulo (cambios locales sin guardar)
        const dirtyModules = new Set();

        // Snapshot inicial de cada módulo (para detectar cambios)
        const initialSnapshot = {};
        document.querySelectorAll('.checkbox-grid[data-modulo]').forEach(grid => {
            const mod = grid.dataset.modulo;
            initialSnapshot[mod] = new Set(
                Array.from(grid.querySelectorAll('input[type="checkbox"]:checked'))
                .map(cb => cb.value)
            );
        });

        function actualizarContadorGlobal() {
            const n = form.querySelectorAll('input[name="permisos[]"]:checked').length;
            contador.textContent = `${n} permiso${n !== 1 ? 's' : ''} seleccionado${n !== 1 ? 's' : ''}`;
        }

        function actualizarBadgesModulo() {
            document.querySelectorAll('.checkbox-grid[data-modulo]').forEach(grid => {
                const mod = grid.dataset.modulo;
                const total = grid.querySelectorAll('input[type="checkbox"]').length;
                const marcados = grid.querySelectorAll('input[type="checkbox"]:checked').length;
                const badge = document.querySelector(`.badge-modulo[data-modulo="${mod}"]`);
                if (badge) badge.textContent = `${marcados} / ${total}`;
            });
        }

        function moduloEstaDirty(mod) {
            const grid = document.querySelector(`.checkbox-grid[data-modulo="${mod}"]`);
            if (!grid) return false;

            const actual = new Set(
                Array.from(grid.querySelectorAll('input[type="checkbox"]:checked'))
                .map(cb => cb.value)
            );
            const inicial = initialSnapshot[mod] || new Set();

            if (actual.size !== inicial.size) return true;
            for (const v of actual)
                if (!inicial.has(v)) return true;
            return false;
        }

        function actualizarEstadoModulo(mod) {
            const dirty = moduloEstaDirty(mod);
            const status = document.querySelector(`.permisos-card-status[data-status-modulo="${mod}"]`);

            if (status) {
                if (dirty) {
                    status.textContent = '● Cambios sin guardar';
                    status.classList.add('is-dirty');
                    status.classList.remove('is-saved');
                } else {
                    status.textContent = '';
                    status.classList.remove('is-dirty', 'is-saved');
                }
            }

            if (dirty) dirtyModules.add(mod);
            else dirtyModules.delete(mod);

            // Contador global de cambios sin guardar
            if (dirtyModules.size > 0) {
                contCambios.style.display = '';
                contCambios.textContent = `${dirtyModules.size} módulo${dirtyModules.size !== 1 ? 's' : ''} sin guardar`;
            } else {
                contCambios.style.display = 'none';
            }
        }

        function actualizarTodo() {
            actualizarContadorGlobal();
            actualizarBadgesModulo();
            document.querySelectorAll('.checkbox-grid[data-modulo]').forEach(g => {
                actualizarEstadoModulo(g.dataset.modulo);
            });
        }

        // ── Toggle Todos / Ninguno ──
        document.querySelectorAll('.js-toggle-modulo').forEach(b => {
            b.addEventListener('click', () => {
                const mod = b.dataset.modulo;
                const checked = b.dataset.checked === '1';
                form.querySelectorAll(`input[data-modulo="${mod}"]`).forEach(cb => {
                    cb.checked = checked;
                });
                actualizarTodo();
            });
        });

        // ── Cambio en cualquier checkbox ──
        form.addEventListener('change', actualizarTodo);
        actualizarTodo();

        // ── Guardado por módulo (AJAX) ──
        document.querySelectorAll('.js-guardar-modulo').forEach(btn => {
            btn.addEventListener('click', async () => {
                const mod = btn.dataset.modulo;
                const originalText = btn.innerHTML;

                btn.disabled = true;
                btn.classList.add('spinning');

                // Recolectar solo los IDs de este módulo
                const ids = Array.from(
                    form.querySelectorAll(`input[data-modulo="${mod}"]:checked`)
                ).map(cb => cb.value);

                const body = new URLSearchParams();
                body.append('_token', form.querySelector('input[name="_token"]').value);
                body.append('modulo', mod);
                ids.forEach(id => body.append('permisos[]', id));

                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        body,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        credentials: 'same-origin',
                    });

                    const data = await res.json().catch(() => ({}));

                    if (res.ok && data.success) {
                        // Actualizar snapshot
                        const grid = document.querySelector(`.checkbox-grid[data-modulo="${mod}"]`);
                        initialSnapshot[mod] = new Set(
                            Array.from(grid.querySelectorAll('input[type="checkbox"]:checked'))
                            .map(cb => cb.value)
                        );
                        actualizarEstadoModulo(mod);

                        const status = document.querySelector(`.permisos-card-status[data-status-modulo="${mod}"]`);
                        if (status) {
                            status.textContent = '✓ Guardado';
                            status.classList.remove('is-dirty');
                            status.classList.add('is-saved');
                            setTimeout(() => {
                                status.textContent = '';
                                status.classList.remove('is-saved');
                            }, 2500);
                        }

                        if (window.mostrarToast) {
                            window.mostrarToast('success', data.message || `Permisos de "${mod}" guardados`);
                        }
                    } else {
                        if (window.mostrarToast) {
                            window.mostrarToast('error', data.message || 'Error al guardar el módulo');
                        }
                    }
                } catch (err) {
                    if (window.mostrarToast) {
                        window.mostrarToast('error', err.message || 'Error de red');
                    }
                } finally {
                    btn.disabled = false;
                    btn.classList.remove('spinning');
                    btn.innerHTML = originalText;
                }
            });
        });

        // ── Guardado global (todo) ──
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            btnGlobal.disabled = true;
            btnGlobal.classList.add('spinning');

            const formData = new FormData(form);
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content ||
                formData.get('_token');

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    credentials: 'same-origin',
                });

                const data = await res.json().catch(() => ({}));

                if (res.ok && data.success) {
                    if (window.mostrarToast) window.mostrarToast('success', data.message || 'Permisos actualizados');
                    dirtyModules.clear();
                    setTimeout(() => window.location.href = "{{ route('admin.roles.index') }}", 800);
                } else if (res.status === 422 && data.errors) {
                    const primerError = Object.values(data.errors)[0]?.[0] || 'Datos inválidos';
                    if (window.mostrarToast) window.mostrarToast('warning', primerError);
                } else {
                    if (window.mostrarToast) window.mostrarToast('error', data.message || 'Error al guardar');
                }
            } catch (err) {
                if (window.mostrarToast) window.mostrarToast('error', err.message || 'Error de red');
            } finally {
                btnGlobal.disabled = false;
                btnGlobal.classList.remove('spinning');
            }
        });

        // ── Aviso al salir con cambios sin guardar ──
        window.addEventListener('beforeunload', e => {
            if (dirtyModules.size > 0) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    });
</script>
@endpush
