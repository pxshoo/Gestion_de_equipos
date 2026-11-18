<section class="inventory-overview" aria-labelledby="inventoryTitle">
    <div class="overview-content">
        <div class="overview-eyebrow"><span class="overview-mark" aria-hidden="true"></span> {{ config('app.name') }} <span class="overview-divider" aria-hidden="true">/</span> Control de activos</div>
        <h1 id="inventoryTitle">Tu inventario.<br><span>Todo bajo control.</span></h1>
        <p>Equipos, personas y movimientos, conectados en un solo lugar.</p>
        <div class="overview-context"><i class="bi bi-building" aria-hidden="true"></i> {{ $departamentoSeleccionado === '__sin_departamento__' ? 'Sin departamento' : ($departamentoSeleccionado ?: 'Todos los departamentos') }} <span>{{ $equipos->count() }} equipos visibles</span></div>
    </div>
    <div class="overview-values">
        <div class="overview-value"><span>Valor actual del inventario</span><strong>$ {{ number_format($valorActual, 0, ',', '.') }}</strong><small>De los equipos de esta vista</small></div>
        <div class="overview-bottom"><span><i class="bi bi-grid-1x2" aria-hidden="true"></i> {{ $departamentos->count() }} departamentos</span><span><i class="bi bi-clock" aria-hidden="true"></i> {{ now()->format('d/m/Y') }}</span></div>
    </div>
</section>
