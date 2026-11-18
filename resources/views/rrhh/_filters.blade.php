@php
    $filterLabels = ['search' => 'Búsqueda', 'technical' => 'Técnicas', 'soft' => 'Blandas', 'certification' => 'Certificación', 'education' => 'Formación', 'experience_min' => 'Experiencia mínima', 'experience_max' => 'Experiencia máxima', 'certifications_state' => 'Certificaciones', 'status' => 'Estado', 'processing' => 'Extracción', 'date_from' => 'Desde', 'date_to' => 'Hasta'];
    $processingLabels = ['pending' => 'En espera', 'processing' => 'Procesando', 'completed' => 'Completada', 'failed' => 'Con error'];
    $certificationLabels = ['yes' => 'Con certificaciones', 'no' => 'Sin certificaciones informadas', 'unknown' => 'Pendiente de extracción'];
    $filterLabels['applied_position'] = 'Cargo';
    $positionLabels = $positionOptions + ['sin_cargo' => 'Sin cargo indicado'];
    $controlClass = 'hr-field mt-2';
    $advancedCount = count(\Illuminate\Support\Arr::except($filters, ['search', 'applied_position', 'status']));
    $chartQuery = ($chartPeriod ?? 'month') === 'month' ? [] : ['chart_period' => $chartPeriod];
@endphp
<form method="GET" action="{{ route('rrhh.index') }}" role="search" aria-label="Filtrar candidatos" class="hr-search-form">
    @if($chartQuery)<input type="hidden" name="chart_period" value="{{ $chartPeriod }}">@endif
    <div class="hr-search-main">
        <div class="hr-search-grid">
            <div class="min-w-0">
                <label for="search" class="hr-control-label">Nombre o habilidad</label>
                <div class="relative mt-2"><x-rrhh.icon name="search" class="pointer-events-none absolute left-3 top-3.5 h-5 w-5 hr-accent"/><input type="search" id="search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="255" placeholder="Nombre, Python, Power BI…" aria-describedby="search-help" class="hr-field !pl-10"></div>
            </div>
            <div class="min-w-0">
                <label for="filter-position" class="hr-control-label">Cargo de postulación</label>
                <select id="filter-position" name="applied_position" class="hr-field mt-2">
                    <option value="">Todos los cargos</option>
                    @foreach($positionLabels as $value => $label)<option value="{{ $value }}" @selected(($filters['applied_position'] ?? '') === $value)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="min-w-0">
                <label for="filter-status" class="hr-control-label">Estado del candidato</label>
                <select id="filter-status" name="status" class="hr-field mt-2"><option value="">Todos los estados</option>@foreach(\App\Models\Candidato::ESTADOS as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select>
            </div>
            <button type="submit" class="hr-button-primary hr-search-submit"><x-rrhh.icon name="search" class="h-4 w-4"/>Buscar candidatos</button>
        </div>
        <p id="search-help" class="mt-3 text-xs leading-5 hr-muted">Busca por nombre, formación o habilidades y combina cargo y estado para afinar los resultados.</p>
    </div>

    <details id="candidate-filters" x-ref="advancedFilters" class="hr-filter-panel hr-advanced-panel mt-4">
        <summary x-ref="filterToggle" class="hr-filter-summary focus-visible:ring-2 focus-visible:ring-indigo-500">
            <span class="flex flex-wrap items-center gap-2"><x-rrhh.icon name="filter" class="h-4 w-4 hr-accent"/>Más criterios de búsqueda @if($advancedCount)<span class="hr-pill hr-pill-indigo">{{ $advancedCount }} activos</span>@endif</span>
            <span class="flex shrink-0 items-center gap-2 text-xs font-medium hr-accent"><span class="hr-filter-show-more">Personalizar</span><span class="hr-filter-show-less">Mostrar menos</span><x-rrhh.icon name="chevron" class="hr-chevron"/></span>
        </summary>
        <div class="hr-filter-body px-4 sm:px-5">
            <fieldset class="hr-filter-group hr-filter-group-purple">
                <legend class="float-left mb-2 flex w-full items-center gap-2 text-sm font-semibold"><x-rrhh.icon name="sparkles" class="h-4 w-4 hr-accent"/>Habilidades y certificaciones</legend>
                <p class="clear-both text-xs leading-relaxed hr-muted">Separa habilidades con comas para exigir todas: Python, SQL. Cada campo busca solo en su categoría.</p>
                <p class="mt-1 text-xs leading-relaxed hr-muted">Las habilidades aún no extraídas no aparecen al filtrar por categoría.</p>
                <div class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    @foreach(['technical' => ['Habilidades técnicas', 'Python, SQL'], 'soft' => ['Habilidades blandas', 'Empatía, colaboración'], 'certification' => ['Nombre de certificación', 'AWS, Scrum']] as $name => [$label, $placeholder])
                        <label class="block text-sm text-gray-700" for="filter-{{ $name }}">{{ $label }}<input id="filter-{{ $name }}" name="{{ $name }}" maxlength="255" value="{{ $filters[$name] ?? '' }}" placeholder="{{ $placeholder }}" class="{{ $controlClass }}"></label>
                    @endforeach
                    <label class="block text-sm text-gray-700" for="filter-certifications_state">Certificaciones<select id="filter-certifications_state" name="certifications_state" class="{{ $controlClass }}"><option value="">Todas</option>@foreach($certificationLabels as $value => $label)<option value="{{ $value }}" @selected(($filters['certifications_state'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
                </div>
            </fieldset>
            <fieldset class="hr-filter-group hr-filter-group-blue">
                <legend class="float-left mb-2 flex w-full items-center gap-2 text-sm font-semibold"><x-rrhh.icon name="education" class="h-4 w-4 hr-accent"/>Formación y experiencia</legend>
                <p class="clear-both text-xs hr-muted">Los rangos de experiencia incluyen ambos extremos. Los CV sin ese dato quedan fuera del rango.</p>
                <div class="mt-4 grid gap-4 md:grid-cols-3">
                    <label for="filter-education" class="block text-sm text-gray-700">Nivel educativo<input id="filter-education" name="education" maxlength="255" value="{{ $filters['education'] ?? '' }}" placeholder="Ingeniería, técnico…" class="{{ $controlClass }}"></label>
                    @foreach(['experience_min' => 'Años mínimos', 'experience_max' => 'Años máximos'] as $name => $label)
                        <label for="filter-{{ $name }}" class="block text-sm text-gray-700">{{ $label }}<input type="number" id="filter-{{ $name }}" name="{{ $name }}" min="0" max="100" step="1" value="{{ $filters[$name] ?? '' }}" placeholder="Sin límite" class="{{ $controlClass }}"></label>
                    @endforeach
                </div>
            </fieldset>
            <fieldset class="hr-filter-group hr-filter-group-gold">
                <legend class="float-left mb-2 flex w-full items-center gap-2 text-sm font-semibold"><x-rrhh.icon name="briefcase" class="h-4 w-4 hr-accent"/>Proceso de selección</legend>
                <p class="clear-both text-xs hr-muted">Consulta también los CV en espera o con errores de extracción mientras recibes postulaciones.</p>
                <div class="mt-4 grid gap-4 md:grid-cols-3">
                    @foreach(['processing' => ['Extracción del CV', $processingLabels]] as $name => [$label, $options])
                        <label for="filter-{{ $name }}" class="block text-sm text-gray-700">{{ $label }}<select id="filter-{{ $name }}" name="{{ $name }}" class="{{ $controlClass }}"><option value="">Todos</option>@foreach($options as $value => $option)<option value="{{ $value }}" @selected(($filters[$name] ?? '') === $value)>{{ $option }}</option>@endforeach</select></label>
                    @endforeach
                    @foreach(['date_from' => 'Postulaciones desde', 'date_to' => 'Postulaciones hasta'] as $name => $label)
                        <label for="filter-{{ $name }}" class="block text-sm text-gray-700">{{ $label }}<input type="date" id="filter-{{ $name }}" name="{{ $name }}" value="{{ $filters[$name] ?? '' }}" class="{{ $controlClass }}"></label>
                    @endforeach
                </div>
            </fieldset>
        </div>
        <div class="hr-filter-footer">
            <button type="submit" class="hr-button-primary">Aplicar filtros</button>
            <a href="{{ route('rrhh.index', $chartQuery) }}" class="rounded text-sm font-medium hr-muted underline focus-visible:ring-2 focus-visible:ring-indigo-500">Limpiar todo</a>
            <button type="button" class="hr-button-secondary sm:ml-auto" @click="$refs.advancedFilters.open = false; $refs.filterToggle.focus()"><span>Mostrar menos</span><x-rrhh.icon name="chevron" class="h-4 w-4 rotate-180"/></button>
        </div>
    </details>
    @if($errors->any())<div role="alert" class="hr-notice hr-notice-error mt-3 !block"><p class="font-semibold">Revisa los filtros:</p><ul class="mt-1 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
</form>
<div class="hr-filter-results">
<div class="flex min-w-0 flex-1 flex-col gap-2">
    <p class="text-sm font-semibold">{{ $candidatos->total() }} {{ $candidatos->total() === 1 ? 'postulación encontrada' : 'postulaciones encontradas' }}</p>
    <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2" aria-label="Filtros aplicados">
        @forelse($filters as $key => $value)
            @php
                $displayValue = match($key) { 'applied_position' => $positionLabels[$value] ?? $value, 'status' => \App\Models\Candidato::ESTADOS[$value] ?? $value, 'processing' => $processingLabels[$value] ?? $value, 'certifications_state' => $certificationLabels[$value] ?? $value, default => $value };
            @endphp
            <a href="{{ route('rrhh.index', array_merge(\Illuminate\Support\Arr::except($filters, [$key]), $chartQuery)) }}" aria-label="Quitar filtro {{ $filterLabels[$key] }}: {{ $displayValue }}" class="hr-pill hr-pill-indigo max-w-full break-all no-underline focus-visible:ring-2 focus-visible:ring-indigo-500">{{ $filterLabels[$key] }}: {{ $displayValue }} <span aria-hidden="true">×</span></a>
        @empty
            <p class="py-2 text-xs hr-muted">Mostrando todas las postulaciones.</p>
        @endforelse
        @if(count($filters))<a href="{{ route('rrhh.index', $chartQuery) }}" class="px-2 py-1 text-xs font-medium hr-muted underline">Limpiar todo</a>@endif
    </div>
    </div>
    <div class="hr-results-actions">
        <a href="{{ route('rrhh.index', array_merge($filters, $chartQuery)) }}" class="hr-button-secondary"><x-rrhh.icon name="refresh" class="h-4 w-4"/>Actualizar resultados</a>
        <a href="{{ route('rrhh.export', $filters) }}" class="hr-button-export"><x-rrhh.icon name="download" class="h-4 w-4"/>Exportar a Excel</a>
    </div>
</div>
<p class="hr-export-help"><x-rrhh.icon name="document" class="h-4 w-4 shrink-0"/>El Excel incluye todos los resultados filtrados, también los de otras páginas.</p>
