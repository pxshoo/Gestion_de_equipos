@php
    $features = [
        ['module' => 'Gestión de equipos', 'title' => 'Control de inventario', 'description' => 'Consulta los equipos, sus datos técnicos y su ubicación en un solo lugar.', 'icon' => 'equipment', 'tone' => 'blue'],
        ['module' => 'Gestión de equipos', 'title' => 'Asignación de hardware', 'description' => 'Registra responsables y mantén actualizada la asignación de cada equipo.', 'icon' => 'user', 'tone' => 'blue'],
        ['module' => 'Gestión de equipos', 'title' => 'Historial de reasignaciones', 'description' => 'Revisa los cambios de responsable y conserva la trazabilidad de los equipos.', 'icon' => 'refresh', 'tone' => 'blue'],
        ['module' => 'Recursos Humanos', 'title' => 'Seguimiento de candidatos', 'description' => 'Organiza las postulaciones y acompaña cada etapa del proceso de selección.', 'icon' => 'users', 'tone' => 'gold'],
        ['module' => 'Recursos Humanos', 'title' => 'Revisión de currículums', 'description' => 'Consulta la información de los postulantes y accede a sus CV originales.', 'icon' => 'document', 'tone' => 'gold'],
        ['module' => 'Recursos Humanos', 'title' => 'Búsqueda de postulaciones', 'description' => 'Filtra candidatos por cargo, habilidades y otros datos para facilitar la revisión.', 'icon' => 'search', 'tone' => 'gold'],
    ];
@endphp
<section class="platform-features mt-12 sm:mt-16" aria-labelledby="platform-features-title"
    x-data="{ atStart: true, atEnd: false, update() { const track = this.$refs.track; this.atStart = track.scrollLeft <= 1; this.atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 1; }, move(direction) { const track = this.$refs.track; const card = track.querySelector('[data-feature]'); if (!card) return; const gap = parseFloat(getComputedStyle(track).gap) || 0; track.scrollBy({ left: direction * (card.offsetWidth + gap), behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' }); } }"
    x-init="$nextTick(() => update()); new ResizeObserver(() => update()).observe($refs.track)">
    <div class="flex flex-wrap items-end justify-between gap-5">
        <div>
            <h2 id="platform-features-title" class="text-2xl font-semibold tracking-tight">Conoce tus herramientas</h2>
            <p class="platform-features-intro mt-2 text-sm leading-relaxed">Descubre lo que puedes hacer en cada módulo de Escaleon.</p>
        </div>
        <div class="flex items-center gap-2" aria-label="Controles del carrusel">
            <button type="button" class="platform-carousel-button" aria-label="Funcionalidad anterior" aria-controls="platform-features-track" @click="move(-1)" :disabled="atStart" disabled><x-rrhh.icon name="arrow" class="h-5 w-5 rotate-180"/></button>
            <button type="button" class="platform-carousel-button" aria-label="Funcionalidad siguiente" aria-controls="platform-features-track" @click="move(1)" :disabled="atEnd"><x-rrhh.icon name="arrow" class="h-5 w-5"/></button>
        </div>
    </div>
    <div id="platform-features-track" x-ref="track" @scroll.passive="update()" tabindex="0" role="region" aria-label="Funcionalidades de Escaleon" class="platform-features-track mt-6 flex snap-x snap-mandatory gap-6 overflow-x-auto pb-4">
        @foreach($features as $feature)
            <article data-feature class="platform-feature-card w-[85%] shrink-0 snap-start rounded-2xl border border-slate-100/50 bg-white p-6 transition-all duration-300 hover:-translate-y-1 hover:shadow-xl sm:w-[calc((100%-1.5rem)/2)] lg:w-[calc((100%-3rem)/3)]">
                <span class="platform-feature-icon" data-tone="{{ $feature['tone'] }}"><x-rrhh.icon :name="$feature['icon']" class="h-6 w-6"/></span>
                <p class="platform-feature-module mt-6 text-sm font-medium">{{ $feature['module'] }}</p>
                <h3 class="platform-feature-title mt-2 text-lg font-semibold text-slate-900">{{ $feature['title'] }}</h3>
                <p class="platform-feature-description mt-3 text-sm leading-relaxed text-slate-500">{{ $feature['description'] }}</p>
            </article>
        @endforeach
    </div>
</section>
