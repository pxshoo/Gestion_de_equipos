<x-app-layout brand="escanor">
    <div
        class="hr-ui hr-dashboard py-6 sm:py-8"
        x-data="hrCvMonitor({{ \Illuminate\Support\Js::from(route('rrhh.progress')) }}, {{ \Illuminate\Support\Js::from($candidatos->mapWithKeys(fn ($candidate) => [$candidate->id => $candidate->processingSnapshot()])->all()) }})"
    >
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:space-y-8 sm:px-6 lg:px-8">
            @include('rrhh._hero')

            <div role="status" class="hr-notice hr-notice-error flex-col items-start" x-show="pollError" x-cloak>
                <p x-text="pollError"></p>
                <a href="{{ request()->fullUrl() }}" class="hr-inline-link mt-2">Actualizar resultados</a>
            </div>

            @if (session('status'))
                <div role="status" data-motion-feedback class="hr-notice hr-notice-success">
                    <x-rrhh.icon name="check" class="h-5 w-5 shrink-0"/>
                    <p>{{ session('status') }}</p>
                </div>
            @endif

            @include('rrhh._analytics')

            @include('rrhh._position-management')

            <section aria-labelledby="filters-title" class="hr-surface hr-filters-section">
                <div class="hr-section-heading">
                    <div class="hr-section-intro">
                        <span class="hr-section-icon"><x-rrhh.icon name="search" class="h-6 w-6"/></span>
                        <div><h2 id="filters-title" class="text-xl font-semibold tracking-tight">Filtros de candidatos</h2><p class="mt-1 text-sm leading-relaxed hr-muted">Encuentra el perfil que necesitas. Empieza por lo esencial.</p></div>
                    </div>

                    @include('rrhh._filters')
                </div>
            </section>

            <section aria-labelledby="candidatos-title" class="hr-surface hr-candidates-section overflow-hidden">
                <div class="hr-section-heading hr-postulants-heading">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                        <div>
                            <h2 id="candidatos-title" class="text-xl font-semibold tracking-tight">Postulantes</h2>
                            <p class="mt-2 text-sm leading-relaxed hr-muted">Revisa los CV y actualiza el estado de cada postulación.</p>
                        </div>
                        <span class="hr-pill hr-results-count w-fit">{{ $candidatos->total() }} {{ count($filters) ? 'resultados' : 'en total' }}</span>
                    </div>
                </div>

                @include('rrhh._position-sections')

                @if ($candidatos->hasPages())
                    <div class="hr-pagination p-6 sm:px-8">{{ $candidatos->links('pagination::tailwind') }}</div>
                @endif
            </section>

            <footer class="hr-dashboard-footer flex flex-col justify-between gap-4 pb-4 text-sm leading-relaxed sm:flex-row">
                <span class="flex items-center gap-2"><x-rrhh.icon name="shield" class="h-4 w-4 shrink-0"/>{{ config('rrhh.brand_name', 'Escanor') }} · Recursos Humanos</span>
                <span>La revisión de cada postulación está a cargo de tu equipo.</span>
            </footer>
        </div>

        @include('rrhh._details-dialog')
    </div>

    @include('rrhh._scripts')
</x-app-layout>
