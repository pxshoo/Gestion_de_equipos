@php($welcomeName = \Illuminate\Support\Str::of(auth()->user()?->name ?? '')->squish()->before(' ')->toString())
<section class="hr-admin-hero" aria-labelledby="hr-page-title"
    x-data="{ counts: {{ \Illuminate\Support\Js::from($hrSummary['statuses']) }} }"
    @hr-status-updated.window="if (counts[$event.detail.previous] !== undefined && counts[$event.detail.status] !== undefined) { counts[$event.detail.previous] = Math.max(0, counts[$event.detail.previous] - 1); counts[$event.detail.status]++; }">
    <div class="flex items-center justify-between gap-6 p-6 sm:gap-8 sm:p-8">
        <div class="min-w-0 flex-1">
            <h1 id="hr-page-title" class="break-words text-3xl font-semibold tracking-tight sm:text-4xl">¡Hola{{ $welcomeName !== '' ? ', '.$welcomeName : '' }}!</h1>
            <p class="mt-4 max-w-xl text-sm leading-relaxed hr-muted">Te damos la bienvenida a Recursos Humanos. Revisa las postulaciones y acompaña el próximo paso de tu equipo.</p>
            <div class="mt-6 flex flex-wrap items-center gap-4">
                <a href="{{ route('rrhh.postular') }}" class="hr-button-secondary"><x-rrhh.icon name="upload" class="h-4 w-4"/>Ver portal de postulaciones</a>
                <span class="text-sm hr-muted"><strong class="font-semibold hr-heading">{{ $hrSummary['total'] }}</strong> postulaciones en total</span>
            </div>
        </div>
        <img src="{{ asset('images/rrhh/escanor-leon.png') }}" alt="" aria-hidden="true" width="1844" height="3076" class="hidden h-32 w-auto shrink-0 object-contain sm:block">
    </div>

    <nav aria-label="Filtrar por estado del candidato" class="hr-stage-nav">
        @foreach(\App\Models\Candidato::ESTADOS as $status => $label)
            <a href="{{ route('rrhh.index', array_merge(['status' => $status], $chartPeriod === 'month' ? [] : ['chart_period' => $chartPeriod])) }}" class="hr-stage-link hr-stage-{{ $status }}" @if(($filters['status'] ?? '') === $status) aria-current="page" @endif>
                <span class="min-w-0 text-sm font-medium">{{ $label }}</span>
                <span class="text-2xl font-semibold tabular-nums leading-none" x-text="counts['{{ $status }}']">{{ $hrSummary['statuses'][$status] }}</span>
            </a>
        @endforeach
    </nav>
</section>
