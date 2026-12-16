@extends('layouts.app')

@php
    $pac = $registro->paciente ?? null;
    $edad = $pac->edad ?? null;
@endphp

@section('title', 'Ficha de admisión')
@section('page-title', 'Ficha de admisión')
@section('page-subtitle', 'Expediente clínico')


@section('content')
<div class="ficha-compact">

    {{-- ============ TOOLBAR ============ --}}
    <div class="ficha-toolbar" role="toolbar" aria-label="Acciones de la ficha">
        <a class="btn btn-secondary" href="{{ $navegacionRetorno['url'] }}">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/>
            </svg>
            {{ $navegacionRetorno['texto'] }}
        </a>
        <div class="spacer"></div>
        <a class="btn btn-secondary" href="{{ route('admisiones.ficha-pdf', $registro->id) }}">PDF de la ficha</a>
        <!-- <a class="btn btn-secondary" href="{{ route('admisiones.reporte-paciente', ['admision' => $registro->id, 'formato' => 'pdf']) }}">PDF paciente</a> -->
        <a class="btn btn-secondary" href="{{ route('admisiones.reporte-paciente', $registro->id) }}">Vista reporte</a>
        @can('admisiones.editar')
            <a class="btn btn-primary" href="{{ route('admisiones.edit', $registro->id) }}">Editar</a>
        @endcan
    </div>
    <div class="ficha-toolbar-separator" role="presentation"></div>
    <div class="ficha-toolbar-separator" role="presentation"></div>
    <div class="ficha-toolbar-separator" role="presentation"></div>




    {{-- ============ HEADER PACIENTE ============ --}}
    <div class="ficha-header ficha-header--spaced">

        <div class="ficha-header-main">
            <div class="ficha-avatar" aria-hidden="true">
                {{ mb_strtoupper(mb_substr($pac->nombre_completo ?? 'P', 0, 1)) }}
            </div>
            <div class="min-w-0">
                <div class="ficha-name">{{ $pac->nombre_completo ?? 'Paciente sin nombre' }}</div>
                <div class="ficha-sub">
                    Ficha #{{ $registro->numero_ficha }}
                    @if($registro->created_at) · {{ $registro->created_at->format('d/m/Y H:i') }} @endif
                </div>
            </div>
        </div>
        <div class="ficha-meta">
            <div class="ficha-meta-item">
                <div class="ficha-meta-label">CI / Documento</div>
                <div class="ficha-meta-value">{{ $pac->ci ?? '—' }}</div>
            </div>
            <div class="ficha-meta-item">
                <div class="ficha-meta-label">Nacimiento / Edad</div>
                <div class="ficha-meta-value">
                    {{ $pac->fecha_nacimiento ? $pac->fecha_nacimiento->format('d/m/Y') : '—' }}
                    {{ $edad !== null ? '('.$edad.'a)' : '' }}
                </div>
            </div>
            <div class="ficha-meta-item">
                <div class="ficha-meta-label">Sexo</div>
                <div class="ficha-meta-value">{{ $pac->genero ?? '—' }}</div>
            </div>
            <div class="ficha-meta-item">
                <div class="ficha-meta-label">Estado</div>
                <div class="ficha-meta-value">
                    @if($registro->autorizado ?? false)
                        <span class="f-badge f-badge-ok">Autorizada</span>
                    @else
                        <span class="f-badge f-badge-warn">Pendiente</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ============ EXPEDIENTE ============ --}}
    <div class="ficha-card" id="ficha-detalle">
        <div class="ficha-card-header">
            <div class="icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
                    <rect x="9" y="3" width="6" height="4" rx="1"/>
                    <path d="M9 12h6M9 16h6"/>
                </svg>
            </div>
            Expediente completo
        </div>
        <div class="ficha-card-body">
            @include('reportes.partials.ficha-admision', ['ficha' => $registro, 'soloFicha' => true, 'mostrar3d' => true])

            @canany(['admisiones.autorizar','admisiones.gestionar'])
                @if(auth()->user()->hasAnyRole(['admin', 'subadmin']) || $registro->responsable_id === auth()->id())
                    <div class="ficha-actions">
                        <!-- <button class="btn btn-primary" id="autorizar-ficha" type="button">
                            <span class="btn-spinner" aria-hidden="true"></span>
                            <svg class="btn-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                <polyline points="22 4 12 14.01 9 11.01"/>
                            </svg>
                            <span class="btn-label">Autorizar ficha</span>
                        </button> -->
                        <span id="ficha-resultado" class="ficha-actions-status" role="status" aria-live="polite"></span>
                    </div>
                @endif
            @endcanany
        </div>
    </div>

</div>
@endsection

@push('scripts')
@if(\App\Support\RecursosFrontend::threeLocal())
    <x-three-importmap />
    <script type="module" src="{{ asset('js/odontograma-ficha-3d.js') }}"></script>
@elseif(\App\Support\RecursosFrontend::compilado('resources/js/odontograma-ficha-3d.js'))
    @vite('resources/js/odontograma-ficha-3d.js')
@else
    <script type="module" src="{{ asset('js/odontograma/admision-fallback.js') }}"></script>
@endif
<script>
document.getElementById('autorizar-ficha')?.addEventListener('click', async function () {
    const btn = this;
    const resultado = document.getElementById('ficha-resultado');
    const originalLabel = btn.querySelector('.btn-label')?.textContent || 'Autorizar ficha';

    btn.disabled = true;
    btn.classList.add('loading');
    resultado.textContent = '';
    resultado.classList.remove('is-success', 'is-error');

    try {
        const response = await fetch("{{ route('admisiones.autorizar', $registro->id) }}", {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        });
        const data = await response.json();

        if (data.errors) {
            resultado.textContent = Object.values(data.errors).flat().join(' ');
            resultado.classList.add('is-error');
        } else {
            resultado.textContent = data.message || 'Ficha autorizada correctamente.';
            resultado.classList.add('is-success');
            if (response.ok) {
                setTimeout(() => location.reload(), 800);
            }
        }
    } catch (e) {
        resultado.textContent = 'No se pudo autorizar. Intente nuevamente.';
        resultado.classList.add('is-error');
    } finally {
        btn.disabled = false;
        btn.classList.remove('loading');
        const label = btn.querySelector('.btn-label');
        if (label) label.textContent = originalLabel;
    }
});
</script>
@endpush
