<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reasignaciones | {{ config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg?v=2') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <!-- Bootstrap 5 CSS -->
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @php
        $assetVersion = '10';
    @endphp
    <link rel="stylesheet" href="{{ asset('css/dashboard.css?v=' . $assetVersion) }}">
    <style>
        :root {
            --body-pattern: url('{{ asset('images/circuit-pattern.svg?v=' . $assetVersion) }}');
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/inventory.css?v=2') }}">
    @include('layouts.theme-assets')
    <link rel="stylesheet" href="{{ asset('css/dashboard-pro.css?v=1') }}">
    <link rel="stylesheet" href="{{ asset('css/reassignments-pro.css?v=1') }}">
</head>
<body class="app-page inventory-page pro-dashboard reassignments-page">
    <script>
        try {
            if (localStorage.getItem('inventario-theme') === 'dark') {
                document.body.classList.add('theme-dark');
            }
        } catch (error) {
            // Continuar con el tema claro si el navegador bloquea el almacenamiento.
        }
    </script>
    <div id="pageLoader" aria-live="polite" aria-busy="true">
        <div class="loader-card">
            <div class="loader-orb" aria-hidden="true">
                <img src="{{ asset('images/pc-logo.png?v=' . $assetVersion) }}" alt="{{ config('app.name') }}">
            </div>
            <div class="loader-copy">
                <div class="loader-title">Cargando reasignaciones</div>
                <div class="loader-subtitle">Recopilando el historial de equipos...</div>
                <div class="loader-dots" aria-hidden="true">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </div>
        </div>
    </div>

    @php
        $formatValue = fn ($value) => filled($value) ? $value : '—';
    @endphp

    <div data-motion-page class="container-fluid py-4 app-shell">
        <div class="topbar rounded-4 p-3 mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="brand-logo-wrap">
                        <img src="{{ asset('images/pc-logo.png?v=' . $assetVersion) }}" alt="{{ config('app.name') }}" class="brand-mark">
                    </div>
                    <div>
                        <div class="fw-semibold">{{ config('app.name') }}</div>
                        <div class="topbar-subtitle">Seguimiento de cambios de asignación de equipos</div>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <nav class="top-nav-links">
                        @if(auth()->user()->puedeElegirPlataforma())<a href="{{ route('plataformas.index') }}" class="top-nav-link"><i class="bi bi-grid"></i> Plataformas</a>@endif
                        <a href="{{ route('dashboard') }}" class="top-nav-link"><i class="bi bi-speedometer2"></i> Dashboard</a>
                        <a href="{{ route('reasignaciones.index') }}" class="top-nav-link active"><i class="bi bi-arrow-repeat"></i> Reasignaciones</a>
                        @if (auth()->user()?->isSuperAdmin())
                            <a href="{{ route('usuarios.index') }}" class="top-nav-link"><i class="bi bi-shield-lock"></i> Accesos</a>
                        @endif
                    </nav>
                    <button type="button" class="theme-toggle" id="themeToggle" aria-label="Cambiar tema" aria-pressed="false">
                        <span class="toggle-track">
                            <span class="toggle-thumb">
                                <i class="bi bi-sun-fill sun-icon"></i>
                                <i class="bi bi-moon-fill moon-icon"></i>
                            </span>
                        </span>
                    </button>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-power"></i> Cerrar sesión</button>
                    </form>
                </div>
            </div>
        </div>

        <section class="inventory-overview" aria-labelledby="historyTitle">
            <div class="overview-content">
                <div class="overview-eyebrow"><span class="overview-mark" aria-hidden="true"></span> {{ config('app.name') }} <span class="overview-divider">/</span> Historial de equipos</div>
                <h1 id="historyTitle">Cada equipo tiene<br><span>una historia.</span></h1>
                <p>Consulta quién recibió cada equipo, de quién venía y cuándo cambió de responsable.</p>
                <a href="{{ route('dashboard') }}" class="history-dashboard-link"><i class="bi bi-arrow-left" aria-hidden="true"></i> Volver al inventario</a>
            </div>
            <div class="overview-values">
                <div class="overview-value"><span>Total reasignaciones</span><strong>{{ number_format($totalReasignaciones, 0, ',', '.') }}</strong><small>Movimientos registrados en el inventario</small></div>
                <div class="overview-bottom">
                    <span><i class="bi bi-pc-display me-1" aria-hidden="true"></i> {{ $equiposReasignados }} equipos afectados</span>
                    <span><i class="bi bi-clock-history me-1" aria-hidden="true"></i> Última reasignación: {{ $ultimaReasignacion?->fecha_reasignacion?->format('d/m/Y H:i') ?? '—' }}</span>
                </div>
            </div>
        </section>

        <div class="card soft-card rounded-4 mb-4">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2 mb-3">
                    <div>
                        <div class="section-chip mb-2"><i class="bi bi-arrow-repeat"></i> Resumen rápido</div>
                        <h2 class="history-section-title">Últimas reasignaciones</h2>
                        <p class="subtle-label mb-0">Los cinco movimientos más recientes{{ $search !== '' ? ' de tu búsqueda' : '' }}.</p>
                    </div>
                    <a href="#historial-reasignaciones" class="btn btn-outline-secondary btn-sm">Ir al historial</a>
                </div>

                @if ($ultimasReasignaciones->isEmpty())
                    <div class="text-muted small">No hay reasignaciones registradas aún.</div>
                @else
                    <div class="row g-3">
                        @foreach ($ultimasReasignaciones as $reasignacion)
                            <div class="col-lg-6">
                                <div class="history-entry">
                                    <div class="d-flex justify-content-between gap-2 align-items-start mb-2">
                                        <div>
                                            <div class="history-equipment"><span class="history-equipment-icon" aria-hidden="true"><i class="bi bi-pc-display"></i></span><div><div class="history-code">{{ $reasignacion->codigo_inventario ?? 'Sin código' }}</div><div class="history-device">{{ trim(($reasignacion->marca ?? '') . ' ' . ($reasignacion->modelo ?? '')) ?: 'Cambio de responsable' }}</div></div></div>
                                        </div>
                                        <span class="history-date">
                                            {{ $reasignacion->fecha_reasignacion?->format('d/m/Y H:i') ?? '—' }}
                                        </span>
                                    </div>
                                    <div class="history-assignment">
                                    <i class="bi bi-arrow-down history-transfer" aria-hidden="true"></i>
                                    <div class="small mb-2">
                                        <span class="text-muted">Asignado a:</span>
                                        <span class="fw-semibold">{{ $reasignacion->responsable_destino ?: 'Sin asignar' }}</span>
                                    </div>
                                    <div class="small mb-2">
                                        <span class="text-muted">Ex equipo de:</span>
                                        <span class="fw-semibold">{{ $reasignacion->responsable_origen ?: 'Sin registro anterior' }}</span>
                                    </div>
                                    </div>
                                    <div class="history-actor">
                                        <i class="bi bi-person-check" aria-hidden="true"></i> <span class="text-muted">Realizado por:</span>
                                        <span class="fw-semibold">{{ $reasignacion->cambiado_por_nombre ?: ($reasignacion->cambiadoPor?->name ?? 'Sistema') }}</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="soft-card p-3 p-md-4 mb-4 filter-panel">
            <div class="history-filter-heading"><h2 class="history-section-title">Buscar un movimiento</h2><p class="subtle-label mb-0">Encuentra un equipo o sigue el historial de una persona.</p></div>
            <form method="GET" action="{{ route('reasignaciones.index') }}" class="row g-2 align-items-end" role="search">

                <div class="col-md-8 col-lg-6">
                    <label for="historySearch" class="form-label">Código, responsable o equipo</label>
                    <input
                        id="historySearch"
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        class="form-control"
                        placeholder="Buscar por código, nombre, asignado o marca...">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">Buscar</button>
                </div>
                @if ($search !== '')
                    <div class="col-auto">
                        <a href="{{ route('reasignaciones.index') }}" class="btn btn-outline-secondary">Limpiar</a>
                    </div>
                @endif
            </form>
        </div>

        <div class="table-card p-3 p-md-4" id="historial-reasignaciones">
            <div class="history-table-heading"><div><h2 class="history-section-title">Historial de movimientos</h2><p class="subtle-label mb-0">Responsables, fechas y ubicación de cada reasignación.</p></div><span class="history-result-count">{{ $reasignaciones->total() }} {{ $reasignaciones->total() === 1 ? 'registro' : 'registros' }}</span></div>
            @if ($reasignaciones->isEmpty())
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="bi bi-arrow-repeat"></i></div>
                    <div class="fw-semibold mb-1">Aún no hay reasignaciones registradas</div>
                    <div class="small">Cuando reasignes un equipo desde el dashboard, aparecerá aquí automáticamente.</div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <caption class="visually-hidden">Historial de reasignaciones de equipos y sus responsables</caption>
                        <thead>
                            <tr>
                                <th scope="col">Fecha</th>
                                <th scope="col">Equipo</th>
                                <th scope="col">Asignado a</th>
                                <th scope="col">Ex equipo de</th>
                                <th scope="col">Realizado por</th>
                                <th scope="col">Ubicación</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($reasignaciones as $reasignacion)
                                <tr>
                                    <td class="text-nowrap">
                                        {{ $reasignacion->fecha_reasignacion?->format('d/m/Y H:i') ?? '—' }}
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $formatValue($reasignacion->codigo_inventario) }}</div>
                                        <div class="small text-muted">
                                            {{ $formatValue($reasignacion->equipo_nombre) }}
                                            @if ($reasignacion->marca || $reasignacion->modelo)
                                                &middot; {{ trim(($reasignacion->marca ?? '') . ' ' . ($reasignacion->modelo ?? '')) }}
                                            @endif
                                        </div>
                                    </td>
                                    <td><span class="fw-semibold">{{ $reasignacion->responsable_destino ?: 'Sin asignar' }}</span></td>
                                    <td><span class="text-muted">{{ $reasignacion->responsable_origen ?: 'Sin registro anterior' }}</span></td>
                                    <td>
                                        <div class="fw-semibold">{{ $formatValue($reasignacion->cambiado_por_nombre ?: ($reasignacion->cambiadoPor?->name ?? 'Sistema')) }}</div>
                                        <div class="small text-muted">
                                            @if ($reasignacion->cambiadoPor?->email)
                                                {{ $reasignacion->cambiadoPor->email }}
                                            @else
                                                Registro del sistema
                                            @endif
                                        </div>
                                    </td>
                                    <td>{{ $formatValue($reasignacion->ubicacion) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">
                    {{ $reasignaciones->links() }}
                </div>
            @endif
        </div>
    </div>

    <script>
        const pageLoader = document.getElementById('pageLoader');
        const themeToggle = document.getElementById('themeToggle');
        const themeStorageKey = 'inventario-theme';

        const applyTheme = (theme) => {
            const isDark = theme === 'dark';
            document.body.classList.toggle('theme-dark', isDark);
            if (themeToggle) {
                themeToggle.setAttribute('aria-pressed', String(isDark));
            }
        };

        try {
            const savedTheme = localStorage.getItem(themeStorageKey) || 'light';
            applyTheme(savedTheme);
        } catch (error) {
            applyTheme('light');
        }

        if (themeToggle) {
            themeToggle.addEventListener('click', () => {
                const isDark = !document.body.classList.contains('theme-dark');
                applyTheme(isDark ? 'dark' : 'light');
                try {
                    localStorage.setItem(themeStorageKey, isDark ? 'dark' : 'light');
                } catch (error) {
                    // Ignorar bloqueo del navegador.
                }
            });
        }

        const hidePageLoader = () => {
            if (pageLoader) {
                pageLoader.classList.add('is-hidden');
                document.body.style.overflow = '';
            }
        };

        document.addEventListener('DOMContentLoaded', () => {
            hidePageLoader();
        });

        window.addEventListener('pageshow', (event) => {
            if (event.persisted) {
                hidePageLoader();
            }
        });

        document.body.style.overflow = 'hidden';
    </script>
</body>
</html>
