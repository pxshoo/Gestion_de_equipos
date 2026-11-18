@props(['label' => 'Cargando…'])
<div {{ $attributes->class(['hr-brand-loading']) }} role="status" aria-live="polite" aria-atomic="true">
    <span class="hr-brand-loading-symbol" aria-hidden="true">
        <img src="{{ asset('images/rrhh/grupo-avanze-isotipo.png') }}" alt="" width="242" height="210" class="hr-brand-loading-logo" decoding="async">
    </span>
    <span class="hr-brand-loading-name">{{ request()->routeIs('rrhh.*') ? config('rrhh.brand_name', 'Escanor') : config('app.name') }}</span>
    <span class="hr-brand-loading-caption">{{ $label }}</span>
</div>
