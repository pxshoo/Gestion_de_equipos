@php
    $positionLabels = $positionOptions + ['sin_cargo' => 'Sin cargo indicado'];
    $positionQuery = array_merge($filters, ($chartPeriod ?? 'month') === 'month' ? [] : ['chart_period' => $chartPeriod]);
    $selectedPosition = $filters['applied_position'] ?? '';
    $pageGroups = $candidatos->getCollection()->groupBy(fn ($candidate) => $candidate->applied_position ?? 'sin_cargo');
@endphp
<div class="hr-position-browser px-4 pb-6 sm:px-8">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm font-medium">Explorar por cargo</p>
        <a href="{{ route('rrhh.index', \Illuminate\Support\Arr::except($positionQuery, ['applied_position'])) }}#candidatos-title" class="hr-inline-link min-h-11 inline-flex items-center text-sm" @if(!$selectedPosition) aria-current="true" @endif>Todos los cargos ({{ array_sum($positionCounts) }})</a>
    </div>
    <nav class="hr-position-tabs" aria-label="Cargos de postulación">
        @foreach($positionOptions as $value => $label)
            <a href="{{ route('rrhh.index', array_merge($positionQuery, ['applied_position' => $value])) }}#candidatos-title" class="hr-position-tab" @if($selectedPosition === $value) aria-current="true" @endif>
                <span>{{ $label }}</span><strong class="tabular-nums">{{ $positionCounts[$value] ?? 0 }}</strong>
            </a>
        @endforeach
    </nav>
    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-xs hr-muted">
        <p>Los totales respetan los demás filtros e incluyen todas las páginas.</p>
        @if(($positionCounts['sin_cargo'] ?? 0) || $selectedPosition === 'sin_cargo')
            <a href="{{ route('rrhh.index', array_merge($positionQuery, ['applied_position' => 'sin_cargo'])) }}#candidatos-title" class="hr-inline-link min-h-11 inline-flex items-center" @if($selectedPosition === 'sin_cargo') aria-current="true" @endif>Sin cargo indicado ({{ $positionCounts['sin_cargo'] ?? 0 }})</a>
        @endif
    </div>
</div>
@if($candidatos->isNotEmpty())
    @foreach($positionLabels as $position => $label)
        @if($pageGroups->has($position))
            <section class="hr-position-section" aria-labelledby="position-{{ $position }}" data-position="{{ $position }}">
                <div class="hr-position-heading">
                    <h3 id="position-{{ $position }}" class="flex min-w-0 items-center gap-2 text-base font-semibold"><x-rrhh.icon name="briefcase" class="h-4 w-4 shrink-0 hr-accent"/>{{ $label }}</h3>
                    <span class="shrink-0 text-xs hr-muted">{{ $pageGroups[$position]->count() }} {{ $candidatos->hasPages() ? 'en esta página' : 'postulaciones' }}</span>
                </div>
                <div class="hr-candidate-grid" data-motion-list role="region" aria-label="Postulantes: {{ $label }}">
                    @foreach($pageGroups[$position] as $candidato)
                        @include('rrhh._candidate-card')
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach
@else
    <div class="hr-candidate-grid">
        <div class="hr-cards-empty" role="status">
            <x-rrhh.icon name="search" class="mx-auto mb-6 h-8 w-8 hr-muted"/>
            <p class="text-sm leading-relaxed hr-muted">{{ count($filters) ? 'No se encontraron candidatos con esta combinación de filtros. Prueba quitar alguno o limpiar todo.' : 'Todavía no hay candidatos. Comparte el portal de postulaciones para recibir CV.' }}</p>
            <a href="{{ count($filters) ? route('rrhh.index') : route('rrhh.postular') }}" class="hr-button-secondary mt-6">{{ count($filters) ? 'Limpiar filtros' : 'Ver portal de postulaciones' }}</a>
        </div>
    </div>
@endif
