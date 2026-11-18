@php
    $publishedPositions = $positions->where('is_active', true)->count();
    $pausedPositions = $positions->count() - $publishedPositions;
@endphp
<section aria-labelledby="positions-title" class="hr-surface hr-positions-panel">
    <header class="hr-positions-header">
        <div class="hr-section-intro">
            <span class="hr-section-icon"><x-rrhh.icon name="briefcase" class="h-6 w-6"/></span>
            <div><h2 id="positions-title" class="text-xl font-semibold tracking-tight">Cargos para postular</h2><p class="mt-1 text-sm leading-relaxed">Gestiona las oportunidades que verán los postulantes.</p></div>
        </div>
        <a href="{{ route('rrhh.postular') }}" target="_blank" rel="noopener" class="hr-portal-link">Ver portal<x-rrhh.icon name="external" class="h-4 w-4"/><span class="sr-only"> (abre en otra pestaña)</span></a>
    </header>
    <div class="hr-section-heading">
        @if(session('position_status'))
            <div role="status" class="hr-notice hr-notice-success mb-5"><x-rrhh.icon name="check" class="h-5 w-5 shrink-0"/><p>{{ session('position_status') }}</p></div>
        @endif
        <form method="POST" action="{{ route('rrhh.cargos.store') }}" class="hr-position-create">
            @csrf
            <div class="min-w-0 flex-1">
                <label for="position-name" class="hr-control-label">Publicar un nuevo cargo</label>
                <input id="position-name" name="name" value="{{ is_string(old('name')) ? old('name') : '' }}" required maxlength="120" placeholder="Ej.: Analista de soporte TI" class="hr-field mt-2 w-full" aria-describedby="position-name-help{{ $errors->positions->has('name') ? ' position-name-error' : '' }}" @if($errors->positions->has('name')) aria-invalid="true" @endif>
                @error('name', 'positions')<p id="position-name-error" role="alert" class="hr-error-text mt-2 text-sm">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="hr-button-primary shrink-0"><x-rrhh.icon name="upload" class="h-4 w-4"/>Agregar y publicar</button>
        </form>
        <p id="position-name-help" class="mt-3 flex items-start gap-2 text-xs leading-5 hr-muted"><x-rrhh.icon name="eye" class="mt-0.5 h-4 w-4 shrink-0"/>Aparecerá de inmediato en el portal. Puedes pausarlo cuando quieras. Máximo 120 caracteres.</p>
        @if($errors->positions->has('is_active'))<p role="alert" class="hr-error-text mt-3 text-sm">No se pudo cambiar la publicación del cargo. Actualiza la página y vuelve a intentarlo.</p>@endif
        <details class="hr-filter-panel hr-position-manager mt-6" @if(session('position_status') || $errors->positions->any()) open @endif>
            <summary class="hr-filter-summary">
                <span class="flex min-w-0 flex-wrap items-center gap-3"><x-rrhh.icon name="briefcase" class="h-5 w-5 shrink-0"/><span>Administrar cargos</span><span class="hr-position-count">{{ $publishedPositions }} publicados</span>@if($pausedPositions)<span class="hr-position-count hr-position-count-paused">{{ $pausedPositions }} pausados</span>@endif</span>
                <span class="flex items-center gap-2"><span class="hr-filter-show-more text-xs">Ver listado</span><span class="hr-filter-show-less text-xs">Ocultar</span><x-rrhh.icon name="chevron" class="hr-chevron"/></span>
            </summary>
            <ul class="hr-position-list" aria-label="Cargos registrados">
                @forelse($positions as $position)
                    <li class="hr-managed-position">
                        <span class="hr-position-symbol {{ $position->is_active ? '' : 'hr-position-symbol-paused' }}"><x-rrhh.icon :name="$position->is_active ? 'check' : 'clock'" class="h-5 w-5"/></span>
                        <div class="min-w-0 flex-1"><p class="break-words text-sm font-semibold">{{ $position->name }}</p><p class="mt-1 text-xs hr-muted">{{ $position->is_active ? 'Publicado en el portal' : 'Pausado para nuevas postulaciones' }}</p></div>
                        <form method="POST" action="{{ route('rrhh.cargos.status', $position) }}" class="shrink-0">
                            @csrf @method('PATCH')
                            <input type="hidden" name="is_active" value="{{ $position->is_active ? '0' : '1' }}">
                            <button type="submit" class="hr-position-action {{ $position->is_active ? '' : 'hr-position-action-publish' }}" aria-label="{{ $position->is_active ? 'Pausar' : 'Publicar' }} {{ $position->name }}"><x-rrhh.icon :name="$position->is_active ? 'eye-off' : 'upload'" class="h-4 w-4"/>{{ $position->is_active ? 'Pausar' : 'Publicar' }}</button>
                        </form>
                    </li>
                @empty
                    <li class="p-5 text-sm hr-muted">Aún no hay cargos. Agrega el primero para abrir las postulaciones.</li>
                @endforelse
            </ul>
            <p class="hr-position-manager-help"><x-rrhh.icon name="shield" class="h-4 w-4 shrink-0"/>Pausar oculta el cargo para nuevas postulaciones. Sus candidatos y datos anteriores se conservan.</p>
        </details>
    </div>
</section>
