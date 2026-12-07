<div class="grid min-w-0 gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
    <section aria-labelledby="postulaciones-title" class="hr-surface hr-activity-panel min-w-0">
        <div class="hr-section-heading flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
            <div>
                <h2 id="postulaciones-title" class="flex items-center gap-2 text-lg font-semibold tracking-tight"><x-rrhh.icon name="chart" class="h-5 w-5 shrink-0 hr-accent"/>{{ $chartMeta['title'] }}</h2>
                <p class="mt-2 text-sm leading-relaxed hr-muted">Resumen general. Los filtros se aplican al listado y al Excel.</p>
                <nav aria-label="Agrupar postulaciones" class="hr-chart-periods mt-5">
                    @foreach(['day' => 'Día', 'month' => 'Mes', 'year' => 'Año'] as $period => $label)
                        <a href="{{ route('rrhh.index', array_merge($filters, ['chart_period' => $period])) }}#postulaciones-title" @if($chartPeriod === $period) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            </div>
            <span class="hr-pill hr-results-count w-fit shrink-0">{{ array_sum($chartData['values']) }} CV en el período</span>
        </div>
        <div class="px-6 pb-6 sm:px-8 sm:pb-8">
            <div class="hr-chart-frame relative h-56 sm:h-64">
                <canvas id="postulacionesChart" class="max-w-full" role="img" aria-label="{{ $chartMeta['title'] }}. Consulta también la tabla de datos."></canvas>
            </div>
            <p id="chartError" role="status" class="mt-4 hidden text-sm leading-relaxed hr-muted">No se pudo cargar el gráfico. Consulta la tabla de datos a continuación.</p>
            <details class="mt-4 text-sm hr-muted">
                <summary class="hr-data-toggle">{{ $chartMeta['table_label'] }} <x-rrhh.icon name="chevron" class="hr-chevron"/></summary>
                <table class="mt-4 w-full text-left text-sm">
                    <caption class="sr-only">{{ $chartMeta['title'] }}</caption>
                    <thead><tr><th scope="col" class="py-3 font-semibold hr-heading">{{ $chartMeta['unit'] }}</th><th scope="col" class="py-3 font-semibold hr-heading">Postulaciones</th></tr></thead>
                    <tbody>
                        @foreach($chartData['labels'] as $index => $label)
                            <tr><th scope="row" class="py-2 font-normal">{{ $label }}</th><td class="tabular-nums">{{ $chartData['values'][$index] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        </div>
    </section>

    <aside class="hr-surface hr-processing-panel flex min-w-0 flex-col" aria-labelledby="processing-title"
        x-data="{ processingCounts: {{ \Illuminate\Support\Js::from($hrSummary['processing']) }} }"
        @hr-cv-updated.window="if (processingCounts[$event.detail.previous] !== undefined && processingCounts[$event.detail.status] !== undefined) { processingCounts[$event.detail.previous] = Math.max(0, processingCounts[$event.detail.previous] - 1); processingCounts[$event.detail.status]++; }">
        <div class="hr-section-heading">
            <h2 id="processing-title" class="flex items-center gap-2 text-lg font-semibold tracking-tight"><x-rrhh.icon name="document" class="h-5 w-5"/>Estado de los CV</h2>
            <p class="mt-2 text-sm leading-relaxed hr-muted">Resumen general de la extracción.</p>
        </div>
        <div class="flex-1 space-y-2 px-6 sm:px-8">
            @foreach(['completed' => ['Listos para revisión', 'check'], 'pending' => ['En espera', 'clock'], 'processing' => ['En proceso', 'refresh'], 'failed' => ['Requieren atención', 'document']] as $state => [$label, $icon])
                <a href="{{ route('rrhh.index', array_merge(['processing' => $state], $chartPeriod === 'day' ? [] : ['chart_period' => $chartPeriod])) }}" class="hr-processing-link" @if(($filters['processing'] ?? '') === $state) aria-current="page" @endif>
                    <span class="hr-processing-symbol hr-processing-{{ $state }}"><x-rrhh.icon :name="$icon" class="h-4 w-4"/></span>
                    <span class="min-w-0 flex-1 text-sm">{{ $label }}</span>
                    <strong class="text-base font-semibold tabular-nums" x-text="processingCounts['{{ $state }}']">{{ $hrSummary['processing'][$state] }}</strong>
                </a>
            @endforeach
        </div>
        <p class="p-6 text-sm leading-relaxed hr-muted sm:p-8">Revisa las postulaciones pendientes o abre el CV original para contrastar los datos.</p>
    </aside>
</div>
