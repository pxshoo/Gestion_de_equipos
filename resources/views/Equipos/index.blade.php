<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de equipos | {{ config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg?v=2') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    @php
        $assetVersion = '11';
    @endphp
    <!-- Bootstrap 5 CSS -->
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css?v=' . $assetVersion) }}">
    <!-- Chart.js para Gráficos -->
    <script src="{{ asset('vendor/chart.js/chart.umd.js') }}"></script>
    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Gridstack: layout de widgets arrastrables/redimensionables para el panel personalizable -->
    <link href="{{ asset('vendor/gridstack/gridstack.min.css') }}" rel="stylesheet">
    <script src="{{ asset('vendor/gridstack/gridstack-all.js') }}"></script>
    <style>
        :root {
            --bg: #eef6f5;
            --surface: rgba(255, 255, 255, 0.86);
            --surface-strong: #ffffff;
            --panel-border: rgba(15, 23, 42, 0.08);
            --ink: #0f172a;
            --muted: #475569;
            --brand: #0e6f6a;
            --brand-dark: #0e6f6a;
            --accent: #1fc8bc;
            --accent-soft: rgba(24, 184, 174, 0.12);
        }

        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            background:
                radial-gradient(circle at top left, rgba(24, 184, 174, 0.14), transparent 28%),
                radial-gradient(circle at top right, rgba(14, 111, 106, 0.12), transparent 26%),
                linear-gradient(180deg, #f8fafc 0%, var(--bg) 100%);
            color: var(--ink);
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            z-index: -2;
            background: url('{{ asset('images/circuit-pattern.svg?v=' . $assetVersion) }}') no-repeat right top / min(980px, 82vw) auto;
            opacity: 0.55;
            pointer-events: none;
        }

        body::after {
            content: '';
            position: fixed;
            inset: 0;
            z-index: -3;
            background:
                radial-gradient(circle at 18% 14%, rgba(24, 184, 174, 0.16), transparent 18%),
                radial-gradient(circle at 82% 78%, rgba(31, 200, 188, 0.12), transparent 20%),
                linear-gradient(180deg, #ffffff 0%, #f6fbfb 100%);
        }

        #pageLoader {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: grid;
            place-items: center;
            background:
                radial-gradient(circle at top left, rgba(24, 184, 174, 0.16), transparent 30%),
                linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(240, 251, 250, 0.98));
            backdrop-filter: blur(10px);
            transition: opacity .35s ease, visibility .35s ease;
        }

        #pageLoader.is-hidden {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }

        .loader-card {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.25rem 1.5rem;
            border-radius: 1.5rem;
            background: rgba(255, 255, 255, 0.84);
            border: 1px solid rgba(24, 184, 174, 0.16);
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.12);
        }

        .loader-orb {
            width: 260px;
            height: 78px;
            border-radius: 1.5rem;
            border: 1px solid rgba(24, 184, 174, 0.28);
            background: linear-gradient(135deg, #0f172a, #1e293b);
            display: grid;
            place-items: center;
            overflow: hidden;
            position: relative;
            animation: float 1.8s ease-in-out infinite;
        }

        .loader-orb::after {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 30% 20%, rgba(24, 184, 174, 0.14), transparent 50%);
        }

        .loader-orb img {
            width: 250px;
            height: 70px;
            object-fit: contain;
            position: relative;
            z-index: 1;
        }

        .loader-copy {
            min-width: 180px;
        }

        .loader-title {
            font-size: 1rem;
            font-weight: 700;
            color: var(--ink);
            margin-bottom: .2rem;
        }

        .loader-subtitle {
            color: var(--muted);
            font-size: .9rem;
        }

        .loader-dots {
            display: flex;
            gap: .35rem;
            margin-top: .75rem;
        }

        .loader-dots span {
            width: .55rem;
            height: .55rem;
            border-radius: 999px;
            background: var(--brand);
            opacity: .35;
            animation: pulse 1.1s infinite ease-in-out;
        }

        .loader-dots span:nth-child(2) { animation-delay: .15s; }
        .loader-dots span:nth-child(3) { animation-delay: .3s; }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-6px); }
        }

        @keyframes pulse {
            0%, 80%, 100% { transform: translateY(0); opacity: .35; }
            40% { transform: translateY(-4px); opacity: 1; }
        }

        .app-shell {
            max-width: 1480px;
        }

        .topbar {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.78), rgba(240, 251, 250, 0.88));
            border: 1px solid var(--panel-border);
            backdrop-filter: blur(14px);
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
        }

        .brand-mark {
            width: clamp(160px, 15vw, 230px);
            height: auto;
            display: block;
            filter: drop-shadow(0 10px 18px rgba(15, 23, 42, 0.08));
        }

        .brand-logo-wrap {
            flex: 0 0 auto;
            padding: .6rem 1rem;
            border-radius: 1rem;
            background: linear-gradient(135deg, #0f172a, #1e293b);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .hero {
            background:
                linear-gradient(135deg, rgba(14, 111, 106, 0.98), rgba(24, 184, 174, 0.96) 54%, rgba(31, 200, 188, 0.96)),
                linear-gradient(135deg, #0f766e 0%, #18b8ae 50%, #1fc8bc 100%);
            color: #fff;
            border: 0;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25);
            overflow: hidden;
        }

        .hero::after {
            content: '';
            position: absolute;
            inset: auto -90px -110px auto;
            width: 240px;
            height: 240px;
            border-radius: 999px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.12), rgba(255, 255, 255, 0.02) 62%, transparent 70%);
            pointer-events: none;
        }

        .hero .hero-note {
            position: relative;
        }

        .hero .hero-note::before {
            content: '';
            position: absolute;
            left: -18px;
            top: 4px;
            bottom: 4px;
            width: 5px;
            border-radius: 999px;
            background: linear-gradient(180deg, #fff, rgba(255, 255, 255, 0.2));
        }

        .hero .badge {
            background: rgba(255, 255, 255, 0.92) !important;
            color: var(--brand-dark) !important;
            font-weight: 700;
        }

        .hero h1 {
            font-size: clamp(1.5rem, 2.4vw + 1rem, 2.5rem);
        }

        .hero-kpis {
            display: flex;
            flex-wrap: wrap;
            gap: .75rem;
        }

        .hero-kpi {
            min-width: 140px;
            padding: .85rem 1rem;
            border-radius: 1rem;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(10px);
        }

        .hero-kpi .label {
            font-size: .72rem;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: rgba(255, 255, 255, 0.92);
        }

        .hero-kpi .value {
            font-size: 1.15rem;
            font-weight: 700;
            line-height: 1.1;
        }

        .soft-card,
        .table-card,
        .chart-card {
            background: var(--surface);
            border: 1px solid var(--panel-border);
            backdrop-filter: blur(12px);
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
            border-radius: 1.5rem;
        }

        .hero-note {
            border-left: 4px solid rgba(255, 255, 255, 0.35);
            padding-left: 1rem;
        }

        .stat-card {
            border: 0;
            color: #fff;
            overflow: hidden;
            position: relative;
            min-height: 120px;
            border-radius: 1.35rem;
        }

        .stat-card::after {
            content: '';
            position: absolute;
            inset: auto -20px -40px auto;
            width: 140px;
            height: 140px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.12);
        }

        .stat-total { background: linear-gradient(135deg, #1e293b, #334155); }
        .stat-ok { background: linear-gradient(135deg, #0f5f5a, #1fc8bc); }
        .stat-good { background: linear-gradient(135deg, #155e75, #0891b2); }
        .stat-review { background: linear-gradient(135deg, #b45309, #f59e0b); }
        .stat-mini { background: linear-gradient(135deg, #334155, #475569); }

        .metric-label {
            text-transform: uppercase;
            letter-spacing: .08em;
            font-size: .72rem;
            opacity: .95;
        }

        .metric-value {
            font-size: clamp(1.4rem, 1.6vw + 1rem, 1.9rem);
            font-weight: 800;
            line-height: 1;
        }

        .metric-footnote {
            font-size: .82rem;
            opacity: .92;
        }

        .section-chip {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            padding: .45rem .75rem;
            border-radius: 999px;
            background: #fff;
            color: var(--muted);
            border: 1px solid var(--panel-border);
            font-size: .82rem;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.05);
        }

        .estado-badge {
            font-weight: 600;
        }

        .estado-excelente {
            background-color: #157347;
            color: #ffffff;
        }

        .estado-bueno {
            background-color: #0a58ca;
            color: #ffffff;
        }

        .estado-regular {
            background-color: #997404;
            color: #ffffff;
        }

        .estado-baja {
            background-color: #b02a37;
            color: #ffffff;
        }

        .notify-banner {
            background: var(--accent-soft);
            border: 1px solid rgba(24, 184, 174, 0.3);
            border-radius: 1rem;
            padding: .85rem 1rem;
        }

        .notify-banner-icon {
            font-size: 1.1rem;
            color: var(--brand-dark);
            line-height: 1.4;
        }

        .notify-banner-title {
            font-weight: 700;
            font-size: .85rem;
            color: var(--brand-dark);
            margin-bottom: .25rem;
        }

        .notify-banner-text {
            font-size: .82rem;
            color: var(--ink);
        }

        .notify-email-badge {
            background-color: #ffffff;
            color: var(--brand-dark);
            border: 1px solid rgba(24, 184, 174, 0.35);
            font-weight: 600;
            margin-left: .35rem;
        }

        .table thead th {
            white-space: nowrap;
            font-size: .78rem;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: #334155;
        }

        .table tbody tr {
            transition: transform .15s ease, box-shadow .15s ease, background-color .15s ease;
        }

        .table tbody tr:hover {
            background-color: rgba(29, 78, 216, 0.03);
        }

        .table-card .table > :not(caption) > * > * {
            padding-top: .9rem;
            padding-bottom: .9rem;
        }

        .table-card .table thead {
            background: #f8fafc;
        }

        .table-card .table thead th:first-child {
            border-top-left-radius: 1rem;
        }

        .table-card .table thead th:last-child {
            border-top-right-radius: 1rem;
        }

        .filter-panel .form-control,
        .filter-panel .form-select {
            border-color: rgba(15, 23, 42, 0.12);
            border-radius: .9rem;
            min-height: 46px;
        }

        .btn {
            border-radius: .9rem;
        }

        .subtle-label {
            color: var(--muted);
            font-size: .875rem;
        }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }

        .detail-item {
            background: #f8fafc;
            border: 1px solid rgba(15, 23, 42, 0.08);
            border-radius: 1rem;
            padding: .85rem 1rem;
        }

        .detail-label {
            font-size: .75rem;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: #64748b;
            margin-bottom: .25rem;
        }

        .detail-value {
            font-weight: 600;
            color: #0f172a;
            word-break: break-word;
        }

        .equipo-form-modal .modal-dialog {
            max-width: min(1180px, calc(100vw - 1rem));
        }

        .equipo-form-modal .modal-content {
            max-height: calc(100vh - 1rem);
        }

        .equipo-form-modal .modal-body {
            overflow-y: auto;
            max-height: calc(100vh - 11rem);
        }

        .table-actions {
            white-space: nowrap;
        }

        .brand-subtle {
            color: rgba(255, 255, 255, 0.92);
            font-size: .85rem;
        }

        .hero-text-soft {
            color: rgba(255, 255, 255, 0.88);
        }

        .topbar-subtitle {
            color: var(--muted);
            font-size: .85rem;
        }

        .top-nav-links {
            display: flex;
            gap: .3rem;
            background: rgba(15, 23, 42, 0.04);
            padding: .3rem;
            border-radius: 999px;
            border: 1px solid var(--panel-border);
        }

        .top-nav-link {
            padding: .5rem 1.05rem;
            border-radius: 999px;
            font-size: .85rem;
            font-weight: 600;
            color: var(--muted);
            text-decoration: none;
            transition: background-color .15s ease, color .15s ease, box-shadow .15s ease;
            white-space: nowrap;
        }

        .top-nav-link:hover {
            color: var(--brand-dark);
            background: rgba(255, 255, 255, 0.75);
        }

        .top-nav-link.active {
            background: linear-gradient(135deg, var(--brand), var(--accent));
            color: #fff;
            box-shadow: 0 8px 20px rgba(14, 111, 106, 0.28);
        }

        .grid-stack {
            background: transparent;
        }

        .grid-stack-item-content {
            border-radius: 1.1rem;
            overflow: hidden;
            box-shadow: 0 8px 22px rgba(15, 23, 42, 0.08);
        }

        .widget-card {
            height: 100%;
            display: flex;
            flex-direction: column;
            padding: 1rem 1.1rem;
            color: #fff;
            position: relative;
        }

        .widget-card .widget-remove {
            position: absolute;
            top: .5rem;
            right: .5rem;
            border: 0;
            background: rgba(255, 255, 255, 0.18);
            color: #fff;
            width: 1.6rem;
            height: 1.6rem;
            border-radius: 999px;
            font-size: .75rem;
            line-height: 1;
            display: grid;
            place-items: center;
            opacity: 0;
            transition: opacity .15s ease, background .15s ease;
        }

        .grid-stack-item-content:hover .widget-remove {
            opacity: 1;
        }

        .widget-card .widget-remove:hover {
            background: rgba(255, 255, 255, 0.32);
        }

        .widget-card.widget-light {
            color: var(--ink);
            background: var(--surface-strong) !important;
            border: 1px solid var(--panel-border);
        }

        .widget-card .widget-label {
            text-transform: uppercase;
            letter-spacing: .08em;
            font-size: .7rem;
            opacity: .9;
        }

        .widget-card .widget-value {
            font-size: clamp(1.3rem, 1.6vw + 1rem, 1.9rem);
            font-weight: 800;
            line-height: 1.15;
            margin-top: .35rem;
        }

        .widget-card .widget-footnote {
            font-size: .78rem;
            opacity: .9;
            margin-top: auto;
            padding-top: .5rem;
        }

        .widget-catalog-item {
            border: 1px solid var(--panel-border);
            border-radius: 1rem;
            padding: .75rem .9rem;
            display: flex;
            align-items: flex-start;
            gap: .6rem;
        }



        @media (max-width: 768px) {
            .detail-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 1400px) {
            .app-shell {
                max-width: 100%;
            }
        }

        @media (max-width: 992px) {
            .topbar .brand-logo-wrap {
                padding: .45rem .75rem;
            }

            .hero .card-body {
                padding: 1.5rem !important;
            }

            .top-nav-link {
                padding: .4rem .75rem;
                font-size: .8rem;
            }
        }

        @media (max-width: 576px) {
            .app-shell {
                padding-left: .6rem !important;
                padding-right: .6rem !important;
            }

            .topbar {
                padding: .75rem !important;
            }

            .brand-mark {
                width: clamp(120px, 38vw, 170px);
            }

            .topbar-subtitle {
                font-size: .78rem;
            }

            .top-nav-links {
                width: 100%;
                justify-content: space-between;
            }

            .top-nav-link {
                flex: 1 1 0;
                text-align: center;
                padding: .5rem .35rem;
                font-size: .75rem;
            }

            .hero {
                border-radius: 1.1rem !important;
            }

            .hero .card-body {
                padding: 1.1rem !important;
            }

            .hero h1 {
                font-size: 1.4rem;
            }

            .hero-kpi {
                min-width: calc(50% - .4rem);
                flex: 1 1 calc(50% - .4rem);
            }

            .stat-card,
            .widget-card {
                min-height: 100px;
            }

            .widget-card .widget-value {
                font-size: 1.35rem;
            }

            .section-chip {
                font-size: .75rem;
            }

            .table thead th,
            .table tbody td {
                font-size: .78rem;
            }

            .table-card .table > :not(caption) > * > * {
                padding-top: .6rem;
                padding-bottom: .6rem;
            }

            .detail-item {
                padding: .65rem .8rem;
            }

            .grid-stack-item-content {
                position: relative !important;
            }
        }

        body {
            background: var(--surface-soft, #f4f7fb);
            color: var(--text-color, #101827);
            transition: background-color 0.35s ease, color 0.35s ease;
        }

        body.theme-dark {
            --bg: #020817;
            --surface-soft: #0f172a;
            --surface: rgba(15, 23, 42, 0.92);
            --surface-strong: #111827;
            --panel-border: rgba(148, 163, 184, 0.2);
            --ink: #f8fafc;
            --muted: #dfeafc;
            --brand: #2dd4bf;
            --brand-dark: #5eead4;
            --accent: #67e8f9;
            --accent-soft: rgba(45, 212, 191, 0.12);
            --text-color: #f8fafc;
            --text-muted: #dfeafc;
            --border-color: rgba(148, 163, 184, 0.2);
            --primary-soft: rgba(96, 165, 250, 0.15);
            --shadow-color: rgba(2, 6, 23, 0.45);
            --bs-body-bg: #0f172a;
            --bs-body-color: #f8fafc;
            --bs-secondary-color: #dfeafc;
            --bs-secondary-color-rgb: 223, 234, 252;
            --bs-tertiary-color: rgba(223, 234, 252, 0.7);
            --bs-body-color-rgb: 248, 250, 252;
            background:
                radial-gradient(circle at top left, rgba(45, 212, 191, 0.12), transparent 26%),
                radial-gradient(circle at top right, rgba(103, 232, 249, 0.08), transparent 24%),
                linear-gradient(180deg, #020817 0%, #0f172a 100%);
            color: var(--ink);
        }

        body.theme-dark::before {
            opacity: 0.2;
        }

        body.theme-dark::after {
            background:
                radial-gradient(circle at 18% 14%, rgba(45, 212, 191, 0.12), transparent 18%),
                radial-gradient(circle at 82% 78%, rgba(103, 232, 249, 0.08), transparent 20%),
                linear-gradient(180deg, #020817 0%, #0f172a 100%);
        }

        body.theme-dark .topbar,
        body.theme-dark .soft-card,
        body.theme-dark .table-card,
        body.theme-dark .chart-card,
        body.theme-dark .filter-panel,
        body.theme-dark .detail-item,
        body.theme-dark .widget-card.widget-light,
        body.theme-dark .section-chip,
        body.theme-dark .notify-banner,
        body.theme-dark .top-nav-links,
        body.theme-dark .card,
        body.theme-dark .modal-content,
        body.theme-dark .dropdown-menu {
            background: rgba(15, 23, 42, 0.92);
            border-color: var(--panel-border);
            box-shadow: 0 12px 32px rgba(2, 6, 23, 0.3);
            color: var(--ink);
        }

        body.theme-dark .card {
            background: rgba(15, 23, 42, 0.88);
        }

        body.theme-dark .topbar {
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.94), rgba(17, 24, 39, 0.96));
        }

        body.theme-dark .table thead th,
        body.theme-dark .detail-label,
        body.theme-dark .subtle-label,
        body.theme-dark .topbar-subtitle,
        body.theme-dark .top-nav-link,
        body.theme-dark .muted,
        body.theme-dark .widget-card .widget-footnote,
        body.theme-dark .metric-footnote,
        body.theme-dark .text-muted,
        body.theme-dark .small,
        body.theme-dark .form-text,
        body.theme-dark .modal-header .btn-close {
            color: var(--muted);
        }

        body.theme-dark .table tbody td,
        body.theme-dark .table tbody th,
        body.theme-dark .table thead th,
        body.theme-dark .detail-value,
        body.theme-dark .filter-panel label,
        body.theme-dark .card-title,
        body.theme-dark .card-subtitle,
        body.theme-dark h1,
        body.theme-dark h2,
        body.theme-dark h3,
        body.theme-dark h4,
        body.theme-dark h5,
        body.theme-dark h6,
        body.theme-dark p,
        body.theme-dark span,
        body.theme-dark .btn,
        body.theme-dark .form-control,
        body.theme-dark .form-select,
        body.theme-dark .form-label,
        body.theme-dark .modal-title,
        body.theme-dark .modal-body,
        body.theme-dark .nav-link {
            color: var(--ink);
        }

        body.theme-dark .table thead {
            background: rgba(30, 41, 59, 0.9);
        }

        body.theme-dark .table tbody tr:hover {
            background: rgba(96, 165, 250, 0.08);
        }

        body.theme-dark .form-control,
        body.theme-dark .form-select,
        body.theme-dark .form-check-input,
        body.theme-dark .btn-outline-primary,
        body.theme-dark .btn-outline-secondary,
        body.theme-dark .btn-outline-danger,
        body.theme-dark .btn-light,
        body.theme-dark .btn-primary,
        body.theme-dark .btn-secondary {
            background: rgba(15, 23, 42, 0.85);
            border-color: var(--panel-border);
            color: var(--ink);
        }

        body.theme-dark .btn-primary {
            background: linear-gradient(135deg, var(--brand), var(--accent));
            color: #06212a;
            border-color: transparent;
        }

        body.theme-dark .btn-outline-primary,
        body.theme-dark .btn-outline-secondary,
        body.theme-dark .btn-outline-danger {
            background: rgba(15, 23, 42, 0.88);
        }

        body.theme-dark .form-control::placeholder,
        body.theme-dark .form-select::placeholder {
            color: var(--muted);
        }

        body.theme-dark .modal-header,
        body.theme-dark .modal-footer {
            border-color: var(--panel-border);
            background: rgba(15, 23, 42, 0.92);
        }

        body.theme-dark .top-nav-link:hover {
            color: var(--ink);
            background: rgba(148, 163, 184, 0.08);
        }

        body.theme-dark .top-nav-link.active {
            background: linear-gradient(135deg, var(--brand), var(--accent));
            color: #06212a;
        }

        body.theme-dark .section-chip {
            background: rgba(15, 23, 42, 0.85);
            color: var(--ink);
        }

        body.theme-dark .table thead {
            background: rgba(30, 41, 59, 0.9);
        }

        body.theme-dark .table tbody tr {
            color: var(--ink);
        }

        body.theme-dark .table tbody tr:hover {
            background: rgba(96, 165, 250, 0.08);
        }

        body.theme-dark .filter-panel .form-control,
        body.theme-dark .filter-panel .form-select,
        body.theme-dark .detail-item {
            background: rgba(15, 23, 42, 0.78);
            color: var(--ink);
            border-color: var(--panel-border);
        }

        body.theme-dark .detail-value,
        body.theme-dark .table td,
        body.theme-dark .table th,
        body.theme-dark .widget-card.widget-light,
        body.theme-dark .widget-card .widget-label {
            color: var(--ink);
        }

        body.theme-dark .notify-banner {
            background: rgba(13, 148, 136, 0.12);
            border-color: rgba(45, 212, 191, 0.25);
        }

        body.theme-dark .notify-banner-text,
        body.theme-dark .notify-banner-title {
            color: var(--ink);
        }

        body.theme-dark .theme-toggle {
            background: rgba(148, 163, 184, 0.18);
            box-shadow: inset 0 0 0 1px rgba(148, 163, 184, 0.22);
        }

        .theme-toggle {
            position: relative;
            width: 64px;
            height: 34px;
            border: 0;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.25);
            box-shadow: inset 0 0 0 1px rgba(148, 163, 184, 0.25);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .theme-toggle .toggle-track {
            position: relative;
            display: block;
            width: 100%;
            height: 100%;
        }

        .theme-toggle .toggle-thumb {
            position: absolute;
            top: 4px;
            left: 4px;
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 16px rgba(15, 23, 42, 0.14);
            transition: transform 0.35s ease;
        }

        body.theme-dark .theme-toggle .toggle-thumb {
            transform: translateX(30px);
        }

        .theme-toggle .sun-icon,
        .theme-toggle .moon-icon {
            position: absolute;
            font-size: 0.8rem;
            transition: opacity 0.3s ease, transform 0.3s ease;
        }

        .theme-toggle .sun-icon {
            opacity: 1;
            transform: rotate(0deg);
            color: #f59e0b;
        }

        .theme-toggle .moon-icon {
            opacity: 0;
            transform: rotate(-90deg);
            color: #cbd5e1;
        }

        body.theme-dark .theme-toggle .sun-icon {
            opacity: 0;
            transform: rotate(90deg);
        }

        body.theme-dark .theme-toggle .moon-icon {
            opacity: 1;
            transform: rotate(0deg);
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/inventory.css?v=1') }}">
    @include('layouts.theme-assets')
    <link rel="stylesheet" href="{{ asset('css/dashboard-pro.css?v=3') }}">
    <script src="{{ asset('js/equipo-photo-picker.js?v=1') }}"></script>
</head>
<body class="app-page inventory-page pro-dashboard">
    <div id="pageLoader" aria-live="polite" aria-busy="true">
        <div class="loader-card">
            <div class="loader-orb" aria-hidden="true">
                <img src="{{ asset('images/pc-logo.png?v=' . $assetVersion) }}" alt="{{ config('app.name') }}">
            </div>
            <div class="loader-copy">
                <div class="loader-title">Cargando inventario</div>
                <div class="loader-subtitle">Preparando el panel de equipos...</div>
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
        $formatMoney = fn ($value) => filled($value) ? '$ ' . number_format((float) $value, 0, ',', '.') : '—';
    @endphp
    @php
        $generatedCodes = [
            'Computador' => $nextCodigoComputador,
            'Telefono' => $nextCodigoTelefono,
        ];
    @endphp

    <div data-motion-page class="container-fluid py-4 app-shell">
        @if (session('status'))
            <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4">{{ session('status') }}</div>
        @endif
        @if ($errors->getBag('fotos')->any())
            <div class="alert alert-danger rounded-4" role="alert"><strong>No pudimos guardar las fotos.</strong><ul class="mb-0">@foreach ($errors->getBag('fotos')->all() as $error)<li>{{ $error }}</li>@endforeach</ul><div class="small mt-2">Abre el detalle del equipo y vuelve a seleccionar las fotos.</div></div>
        @endif

        <div class="topbar rounded-4 p-3 mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="brand-logo-wrap">
                        <img src="{{ asset('images/pc-logo.png?v=' . $assetVersion) }}" alt="{{ config('app.name') }}" class="brand-mark">
                    </div>
                    <div>
                        <div class="fw-semibold">{{ config('app.name') }}</div>
                        <div class="topbar-subtitle">Gestión de equipos y control de reasignaciones</div>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <nav class="top-nav-links">
                        @if(auth()->user()->puedeElegirPlataforma())<a href="{{ route('plataformas.index') }}" class="top-nav-link"><i class="bi bi-grid"></i> Plataformas</a>@endif
                        <a href="{{ route('dashboard') }}" class="top-nav-link active"><i class="bi bi-speedometer2"></i> Dashboard</a>
                        <a href="{{ route('reasignaciones.index') }}" class="top-nav-link"><i class="bi bi-arrow-repeat"></i> Reasignaciones</a>
                        @if (auth()->user()?->puedeGestionarRRHH())
                            <a href="{{ route('rrhh.index') }}" class="top-nav-link"><i class="bi bi-people"></i> RRHH</a>
                        @endif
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
                    @if (auth()->user()?->isSuperAdmin())
                    <button
                        type="button"
                        class="btn btn-outline-primary btn-sm"
                        data-bs-toggle="modal"
                        data-bs-target="#notificationEmailsModal">
                        <i class="bi bi-envelope"></i> Correos de notificación ({{ $notificationEmails->count() }})
                    </button>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-power"></i> Cerrar sesión</button>
                    </form>
                </div>
            </div>
        </div>

        @include('Equipos.partials.overview')

        <section class="card soft-card rounded-4 mb-4 metrics-panel" aria-labelledby="metricsTitle">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2 mb-3">
                    <div>

                        <h2 class="fw-bold mb-1" id="metricsTitle">Métricas del inventario</h2>
                        <div class="subtle-label">
                            Resumen de los equipos de esta vista.
                            <span id="metricsUpdatedAt" class="metrics-updated" role="status" aria-live="polite"></span>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="resetWidgetsButton">
                            <i class="bi bi-arrow-counterclockwise"></i> Restablecer panel
                        </button>
                        <button type="button" class="btn btn-primary btn-sm" id="openWidgetCatalogButton" data-bs-toggle="modal" data-bs-target="#widgetCatalogModal">
                            <i class="bi bi-plus-lg"></i> Agregar métrica
                        </button>
                    </div>
                </div>
                <p class="visually-hidden" id="metricKeyboardHelp">Usa Control y las flechas para mover un panel. Usa Control, Mayús y las flechas para cambiar su tamaño.</p>
                <div class="grid-stack" id="metricsGrid" data-motion-list aria-label="Panel de métricas personalizable"></div>
            </div>
        </section>

        @include('Equipos.partials.departments')

        <div class="card soft-card rounded-4 mb-4 filter-panel">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-3">
                    <div>
                        <h2 class="inventory-section-title"><i class="bi bi-search me-2" aria-hidden="true"></i>Encuentra tu equipo</h2>
                        <div class="subtle-label">Escribe un nombre o código. También puedes buscar por marca, modelo o serie.</div>
                    </div>
                    @if ($search !== '' || $estadoSeleccionado !== '' || $tipoSeleccionado !== '' || $departamentoSeleccionado !== '')
                        <a href="{{ url()->current() }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Ver todos los equipos</a>
                    @endif
                </div>

                <form method="GET" action="{{ url()->current() }}" class="row g-3" role="search">
                    <input type="hidden" name="departamento" value="{{ $departamentoSeleccionado }}">
                    <div class="col-lg-5">
                        <label class="form-label" for="inventorySearch">¿Qué equipo buscas?</label>
                        <input type="search" id="inventorySearch" name="search" class="form-control" value="{{ $search }}" placeholder="Ej.: Javiera, EQ-0001 o Lenovo">
                    </div>
                    <div class="col-lg-3">
                        <label class="form-label" for="inventoryEstado">Estado del equipo</label>
                        <select name="estado" id="inventoryEstado" class="form-select">
                            <option value="">Cualquier estado</option>
                            @foreach (['Excelente', 'Bueno', 'Regular', 'Malo', 'De Baja'] as $estado)
                                <option value="{{ $estado }}" @selected($estadoSeleccionado === $estado)>{{ $estado }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-2">
                        <label class="form-label" for="inventoryTipo">Tipo de equipo</label>
                        <select name="tipo" id="inventoryTipo" class="form-select">
                            <option value="">Todos los tipos</option>
                            @foreach ($tiposDisponibles as $tipo)
                                <option value="{{ $tipo }}" @selected($tipoSeleccionado === $tipo)>{{ $tipo }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-2" aria-hidden="true"></i>Buscar equipos</button>
                    </div>
                </form>
                @if ($search !== '' || $estadoSeleccionado !== '' || $tipoSeleccionado !== '' || $departamentoSeleccionado !== '')
                    <div class="inventory-active-filters" aria-label="Filtros aplicados">
                        <span>Estás viendo:</span>
                        @foreach (['search' => $search, 'estado' => $estadoSeleccionado, 'tipo' => $tipoSeleccionado, 'departamento' => $departamentoSeleccionado] as $filterKey => $filterValue)
                            @if ($filterValue !== '')
                                <a href="{{ request()->fullUrlWithQuery([$filterKey => '']) }}" class="inventory-filter-chip" aria-label="Quitar filtro: {{ $filterValue === '__sin_departamento__' ? 'Sin departamento' : $filterValue }}">{{ $filterValue === '__sin_departamento__' ? 'Sin departamento' : $filterValue }}<i class="bi bi-x-lg" aria-hidden="true"></i></a>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="card table-card rounded-4 shadow-sm">
            <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2">
                    <div>
                        <h2 class="inventory-section-title">Tus equipos <span class="inventory-result-count">{{ $equipos->count() }}</span></h2>
                        <div class="subtle-label">Consulta sus detalles o cambia la persona responsable.</div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center justify-content-end gap-2">
                        <form method="GET" action="{{ url()->current() }}" class="sort-toolbar">
                            <input type="hidden" name="departamento" value="{{ $departamentoSeleccionado }}">
                            <input type="hidden" name="search" value="{{ $search }}">
                            <input type="hidden" name="estado" value="{{ $estadoSeleccionado }}">
                            <input type="hidden" name="tipo" value="{{ $tipoSeleccionado }}">
                            <span class="sort-toolbar-icon" aria-hidden="true"><i class="bi bi-sort-down-alt"></i></span>
                            <label for="ordenarPor" class="sort-toolbar-label">Ordenar por</label>
                            <select name="ordenar_por" id="ordenarPor" class="sort-toolbar-select" aria-label="Ordenar listado por">
                                <option value="ubicacion" @selected($ordenarPor === 'ubicacion')>Ubicación</option>
                                <option value="estado" @selected($ordenarPor === 'estado')>Estado</option>
                                <option value="codigo" @selected($ordenarPor === 'codigo')>Código</option>
                            </select>
                            <select name="orden_direccion" class="sort-toolbar-select sort-direction-select" aria-label="Dirección del orden">
                                <option value="asc" @selected($ordenDireccion === 'asc')>A-Z</option>
                                <option value="desc" @selected($ordenDireccion === 'desc')>Z-A</option>
                            </select>
                            <button type="submit" class="sort-toolbar-submit" title="Aplicar ordenamiento" aria-label="Aplicar ordenamiento"><i class="bi bi-arrow-right"></i></button>
                        </form>
                        @if (auth()->user()?->puedeEditar())
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#reasignarEquipoModal">
                                <i class="bi bi-person-up me-1" aria-hidden="true"></i> Reasignar equipo
                            </button>
                        @endif
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="openExportModalButton" data-bs-toggle="modal" data-bs-target="#exportEquiposModal">
                            <i class="bi bi-file-earmark-spreadsheet"></i> Exportar a Excel
                        </button>
                        @if (auth()->user()?->puedeCrear())
                            <button type="button" class="btn btn-primary btn-sm" id="newEquipoButton">Nuevo equipo</button>
                        @endif
                    </div>
                </div>
            </div>
            <div class="card-body px-0 pt-3">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 table-borderless inventory-equipment-table" role="table">
                        <thead class="table-light">
                            <tr>
                                <th>Código</th>
                                <th>Asignado a</th>
                                <th>Tipo</th>
                                <th>Marca / Modelo</th>
                                <th>Costo actual</th>
                                <th>Nº Serie</th>
                                <th>Ubicación</th>
                                <th>Estado</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $departamentoAnterior = null;
                            @endphp
                            @forelse($equipos as $equipo)
                                @if ($loop->first || $departamentoAnterior !== $equipo->departamento)
                                    <tr class="table-light department-row">
                                        <th colspan="9" scope="rowgroup" class="px-4 py-3">
                                            <i class="bi bi-building me-2" aria-hidden="true"></i>{{ $equipo->departamento ?? 'Sin departamento' }}
                                            <span class="badge text-bg-secondary ms-2">{{ $equipos->where('departamento', $equipo->departamento)->count() }}</span>
                                        </th>
                                    </tr>
                                @endif
                                @php
                                    $departamentoAnterior = $equipo->departamento;
                                    $equipoDetail = [
                                        'id' => $equipo->id,
                                        'fotos' => $equipo->fotos->map(fn ($foto) => ['id' => $foto->id, 'url' => route('equipos.fotos.show', [$equipo, $foto]), 'delete_url' => route('equipos.fotos.destroy', [$equipo, $foto])])->values()->all(),
                                        'departamento' => $equipo->departamento,
                                        'codigo' => $equipo->codigo_inventario,
                                        'nombre' => $equipo->nombre,
                                        'asignado_a' => $equipo->asignado_a,
                                        'ex_equipo_de' => $equipo->ex_equipo_de,
                                        'categoria' => $equipo->categoria,
                                        'tipo' => $equipo->tipo,
                                        'marca' => $equipo->marca,
                                        'modelo' => $equipo->modelo,
                                        'numero_serie' => $equipo->numero_serie,
                                        'usuario_pc' => $equipo->usuario_pc,
                                        'procesador' => $equipo->procesador,
                                        'tipo_disco_duro' => $equipo->tipo_disco_duro,
                                        'ram_instalada' => $equipo->ram_instalada,
                                        'pantalla_externa' => $equipo->pantalla_externa,
                                        'marca_monitor' => $equipo->marca_monitor,
                                        'modelo_monitor' => $equipo->modelo_monitor,
                                        'numero_serie_monitor' => $equipo->numero_serie_monitor,
                                        'marca_monitor2' => $equipo->marca_monitor2,
                                        'modelo_monitor2' => $equipo->modelo_monitor2,
                                        'numero_serie_monitor2' => $equipo->numero_serie_monitor2,
                                        'teclado' => $equipo->teclado,
                                        'mouse' => $equipo->mouse,
                                        'base_notebook' => $equipo->base_notebook,
                                        'onedrive_funcionando' => $equipo->onedrive_funcionando,
                                        'respaldo_onedrive' => $equipo->respaldo_onedrive,
                                        'equipo_reasignado_a' => $equipo->equipo_reasignado_a,
                                        'valoracion_equipo' => $equipo->valoracion_equipo,
                                        'valoracion_monitor' => $equipo->valoracion_monitor,
                                        'valoracion_equipo_actual' => $equipo->valoracion_equipo_actual,
                                        'valoracion_equipo_actual_numero' => $equipo->valoracion_equipo_actual_numero,
                                        'mantencion_realizada' => $equipo->mantencion_realizada,
                                        'ubicacion' => $equipo->ubicacion,
                                        'estado' => $equipo->estado,
                                        'observaciones' => $equipo->observaciones,
                                    ];
                                @endphp
                                <tr class="equipment-row" role="row">
                                    <td class="fw-semibold equipment-code" role="cell" data-label="Código">{{ $equipo->codigo_inventario }}@if ($equipo->fotos->isNotEmpty())<div class="small text-muted mt-1"><i class="bi bi-images me-1" aria-hidden="true"></i>{{ $equipo->fotos->count() }} {{ $equipo->fotos->count() === 1 ? 'foto' : 'fotos' }}</div>@endif</td>
                                    <td class="inventory-person-cell" role="cell" data-label="Responsable">
                                        <div class="inventory-person"><span class="inventory-avatar {{ blank($equipo->asignado_a) ? 'is-unassigned' : '' }}" aria-hidden="true">@if (filled($equipo->asignado_a)){{ mb_strtoupper(mb_substr(trim($equipo->asignado_a), 0, 1)) }}@else<i class="bi bi-person"></i>@endif</span><div class="fw-semibold">{{ $equipo->asignado_a ?: 'Sin asignar' }}</div></div>
                                        <div class="small text-muted mt-1">Ex equipo de: {{ $equipo->ex_equipo_de ?: 'Sin registro anterior' }}</div>
                                        <div class="small text-muted">{{ $equipo->categoria }}</div>
                                    </td>
                                    <td role="cell" data-label="Tipo"><span class="badge text-bg-secondary">{{ $equipo->tipo }}</span></td>
                                    <td role="cell" data-label="Marca / Modelo">{{ $equipo->marca }} {{ $equipo->modelo }}</td>
                                    <td class="fw-semibold" role="cell" data-label="Costo actual">$ {{ number_format((float) $equipo->valoracion_equipo_actual_numero, 0, ',', '.') }}</td>
                                    <td role="cell" data-label="Nº Serie"><code>{{ $equipo->numero_serie ?: 'Sin registro' }}</code></td>
                                    <td role="cell" data-label="Ubicación">{{ $equipo->ubicacion ?? 'Sin ubicación' }}</td>
                                    <td role="cell" data-label="Estado">
                                        <span class="badge rounded-pill estado-badge
                                            @if($equipo->estado == 'Excelente') estado-excelente
                                            @elseif($equipo->estado == 'Bueno') estado-bueno
                                            @elseif($equipo->estado == 'Regular') estado-regular
                                            @else estado-baja @endif">
                                            {{ $equipo->estado }}
                                        </span>
                                    </td>
                                    <td class="text-end table-actions" role="cell" data-label="Acciones">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-primary open-equipo-modal"
                                        data-bs-toggle="modal"
                                        data-bs-target="#equipoDetailModal"
                                        data-equipo='@json($equipoDetail)'>
                                        Ver detalle
                                    </button>
                                    @if (auth()->user()?->puedeEditar())
                                        <button type="button" class="btn btn-sm btn-primary ms-1" data-bs-toggle="modal" data-bs-target="#reasignarEquipoModal" data-equipo-id="{{ $equipo->id }}">
                                            <i class="bi bi-person-up" aria-hidden="true"></i> Reasignar
                                        </button>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-secondary ms-1 open-equipo-form"
                                            data-equipo='@json($equipoDetail)'>
                                            Editar
                                        </button>
                                    @endif
                                    @if (auth()->user()?->puedeEliminar())
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-danger ms-1 delete-equipo-btn"
                                            data-id="{{ $equipo->id }}"
                                            data-nombre="{{ $equipo->nombre ?? $equipo->asignado_a ?? $equipo->codigo_inventario }}">
                                            Eliminar
                                        </button>
                                    @endif
                                </td>
                                </tr>
                            @empty
                                <tr>
                                <td colspan="9" class="text-center text-muted py-5"><div class="inventory-empty-icon" aria-hidden="true"><i class="bi bi-search"></i></div><div class="fw-semibold mb-2">No encontramos equipos con estos filtros</div><p class="mb-3 small">Prueba con otro nombre, código o marca, o vuelve a ver el inventario completo.</p><a href="{{ url()->current() }}" class="btn btn-outline-secondary btn-sm">Ver todos los equipos</a></td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @if (auth()->user()?->puedeEditar())
        <div class="modal fade" id="reasignarEquipoModal" tabindex="-1" aria-labelledby="reasignarEquipoTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" id="reasignarEquipoForm" class="modal-content border-0 rounded-4">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header border-0 px-4 pt-4">
                        <h5 class="modal-title fw-bold" id="reasignarEquipoTitle">Reasignar equipo</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body px-4">
                        <p class="subtle-label">El nuevo responsable aparecerá en el listado. El cambio quedará guardado en el historial.</p>
                        @if ($errors->getBag('reasignacion')->any())
                            <div class="alert alert-danger" role="alert">
                                @foreach ($errors->getBag('reasignacion')->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        @endif
                        <label for="reasignarEquipoSelect" class="form-label">Equipo</label>
                        <select id="reasignarEquipoSelect" name="equipo_id" class="form-select mb-3" required>
                            <option value="">Selecciona un equipo del listado</option>
                            @foreach ($equipos as $equipo)
                                <option value="{{ $equipo->id }}" data-responsable="{{ $equipo->asignado_a }}" @selected((string) old('equipo_id') === (string) $equipo->id)>{{ $equipo->codigo_inventario }} — {{ $equipo->marca }} {{ $equipo->modelo }}</option>
                            @endforeach
                        </select>
                        <div class="p-3 rounded-3 bg-body-tertiary mb-3">
                            <div class="subtle-label small">Responsable actual</div>
                            <div class="fw-semibold" id="reasignarResponsableActual" aria-live="polite">Selecciona un equipo</div>
                        </div>
                        <label for="nuevoResponsable" class="form-label">Nuevo responsable del equipo</label>
                        <input type="text" name="nuevo_responsable" id="nuevoResponsable" class="form-control" value="{{ old('nuevo_responsable') }}" maxlength="255" placeholder="Nombre de la persona a cargo" required>
                    </div>
                    <div class="modal-footer border-0 px-4 pb-4">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary" id="confirmarReasignacion" disabled>Confirmar reasignación</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <form id="deleteEquipoForm" method="POST" class="d-none">
        @csrf
        @method('DELETE')
    </form>

    @if (auth()->user()?->isSuperAdmin())
    <div class="modal fade" id="notificationEmailsModal" tabindex="-1" aria-labelledby="notificationEmailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-0 px-4 pt-4 pb-2">
                    <div>
                        <div class="subtle-label">Notificaciones automáticas</div>
                        <h5 class="modal-title fw-bold" id="notificationEmailsModalLabel">Correos de notificación</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body px-4 pb-4">
                    @if ($errors->any())
                        <div class="alert alert-danger border-0 rounded-4">
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <p class="subtle-label">Cada correo agregado aquí recibirá un aviso automático cuando se cree, edite, reasigne o elimine un equipo.</p>

                    <div class="table-responsive mb-4">
                        <table class="table align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Correo</th>
                                    <th>Descripción</th>
                                    <th class="text-end">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($notificationEmails as $notifEmail)
                                    <tr>
                                        <td class="fw-semibold">{{ $notifEmail->email }}</td>
                                        <td class="text-muted">{{ $notifEmail->descripcion ?: '—' }}</td>
                                        <td class="text-end">
                                            <form method="POST" action="{{ route('notificacion-correos.destroy', $notifEmail->id) }}" data-confirm="¿Eliminar el correo {{ $notifEmail->email }} de la lista de notificaciones?" onsubmit="return confirm(this.dataset.confirm);">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Quitar</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-3">No hay correos configurados todavía.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <hr class="my-2">

                    <h6 class="fw-bold text-uppercase text-muted small mb-2">Agregar nuevo correo</h6>
                    <form method="POST" action="{{ route('notificacion-correos.store') }}" class="row g-3">
                        @csrf
                        <div class="col-md-6">
                            <label class="form-label" for="notificationEmailInput">Correo electrónico</label>
                            <input type="email" name="email" id="notificationEmailInput" class="form-control" placeholder="nombre@dominio.com" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="notificationEmailDescriptionInput">Descripción (opcional)</label>
                            <input type="text" name="descripcion" id="notificationEmailDescriptionInput" class="form-control" placeholder="Ej: Jefe de TI, Soporte, etc.">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">Agregar correo</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @endif
    <div class="modal fade" id="equipoDetailModal" tabindex="-1" aria-labelledby="equipoDetailModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-0 px-4 pt-4 pb-2">
                    <div>
                        <div class="subtle-label">Detalle del equipo</div>
                        <h5 class="modal-title fw-bold" id="equipoDetailModalLabel">—</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body px-4 pb-4">
                    <div class="detail-grid">
                        <section class="detail-item equipo-photo-section" aria-labelledby="equipoPhotosTitle">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-3"><h6 id="equipoPhotosTitle" class="fw-bold mb-0"><i class="bi bi-images me-2" aria-hidden="true"></i>Fotos del equipo</h6><span id="equipoPhotosCount" class="small text-muted"></span></div>
                            <div id="equipoPhotosGallery" class="equipo-photo-grid"></div>
                            @if (auth()->user()?->puedeEditar())
                                <form id="equipoPhotosForm" method="POST" enctype="multipart/form-data" class="mt-3">
                                    @csrf
                                    <label for="equipoPhotoFiles" class="form-label">Agregar fotos</label>
                                    <input id="equipoPhotoFiles" class="form-control" type="file" name="fotos[]" accept="image/jpeg,image/png,image/webp" multiple required aria-describedby="equipoPhotoHelp">
                                    <div id="equipoPhotoHelp" class="form-text">Puedes elegir fotos varias veces: se irán sumando. Usa «Quitar» para retirar una antes de guardar. JPG, PNG o WebP; hasta 5 MB por foto y 10 fotos por equipo.</div>
                                    <div id="equipoPhotoPreview" class="equipo-photo-grid mt-3" aria-live="polite"></div>
                                    <button type="submit" class="btn btn-primary btn-sm mt-3"><i class="bi bi-cloud-upload me-1" aria-hidden="true"></i>Guardar fotos</button>
                                </form>
                            @endif
                        </section>
                        <div class="detail-item"><div class="detail-label">Departamento</div><div class="detail-value" id="detailDepartamento">—</div></div>
                        <div class="detail-item"><div class="detail-label">Asignado a</div><div class="detail-value" id="detailNombre">—</div></div>
                        <div class="detail-item"><div class="detail-label">Ex equipo de:</div><div class="detail-value" id="detailExEquipoDe">—</div></div>
                        <div class="detail-item"><div class="detail-label">Categoría / Tipo</div><div class="detail-value" id="detailCategoriaTipo">—</div></div>
                        <div class="detail-item"><div class="detail-label">Código</div><div class="detail-value" id="detailCodigo">—</div></div>
                        <div class="detail-item"><div class="detail-label">Estado</div><div class="detail-value" id="detailEstado">—</div></div>
                        <div class="detail-item"><div class="detail-label">Marca / Modelo</div><div class="detail-value" id="detailMarcaModelo">—</div></div>
                        <div class="detail-item"><div class="detail-label">Nº Serie</div><div class="detail-value" id="detailSerie">—</div></div>
                        <div class="detail-item"><div class="detail-label">Usuario PC</div><div class="detail-value" id="detailUsuarioPc">—</div></div>
                        <div class="detail-item"><div class="detail-label">Procesador</div><div class="detail-value" id="detailProcesador">—</div></div>
                        <div class="detail-item"><div class="detail-label">Disco</div><div class="detail-value" id="detailDisco">—</div></div>
                        <div class="detail-item"><div class="detail-label">RAM</div><div class="detail-value" id="detailRam">—</div></div>
                        <div class="detail-item"><div class="detail-label">Pantalla externa</div><div class="detail-value" id="detailPantallaExterna">—</div></div>
                        <div class="detail-item"><div class="detail-label">Monitor</div><div class="detail-value" id="detailMonitor">—</div></div>
                        <div class="detail-item"><div class="detail-label">Periféricos</div><div class="detail-value" id="detailPerifericos">—</div></div>
                        <div class="detail-item"><div class="detail-label">OneDrive / Respaldo</div><div class="detail-value" id="detailOneDrive">—</div></div>
                        <div class="detail-item"><div class="detail-label">Reasignado a</div><div class="detail-value" id="detailReasignado">—</div></div>
                        <div class="detail-item"><div class="detail-label">Valoración equipo</div><div class="detail-value" id="detailValorEquipo">—</div></div>
                        <div class="detail-item"><div class="detail-label">Valoración monitor</div><div class="detail-value" id="detailValorMonitor">—</div></div>
                        <div class="detail-item"><div class="detail-label">Costo actual</div><div class="detail-value" id="detailCostoActual">—</div></div>
                        <div class="detail-item"><div class="detail-label">Mantención</div><div class="detail-value" id="detailMantencion">—</div></div>
                        <div class="detail-item"><div class="detail-label">Ubicación</div><div class="detail-value" id="detailUbicacion">—</div></div>
                        <div class="detail-item" style="grid-column: 1 / -1;">
                            <div class="detail-label">Observaciones</div>
                            <div class="detail-value" id="detailObservaciones">—</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
                    @if (auth()->user()?->puedeEditar())
                        <button type="button" class="btn btn-primary" id="editFromDetailButton">Editar equipo</button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade equipo-form-modal" id="equipoFormModal" tabindex="-1" aria-labelledby="equipoFormModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <form id="equipoForm" method="POST" enctype="multipart/form-data" action="{{ route('equipos.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="equipoFormMethod" value="POST">
                    <input type="hidden" name="_equipo_id" id="equipoFormId" value="">
                    <div class="modal-header border-0 px-4 pt-4 pb-2">
                        <div>
                            <div class="subtle-label" id="equipoFormSubtitle">Nuevo registro</div>
                            <h5 class="modal-title fw-bold" id="equipoFormModalLabel">Agregar equipo</h5>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body px-4 pb-4">
                        <div class="row g-3">
                            @if ($errors->getBag('equipo')->any())
                                <div class="col-12"><div class="alert alert-danger" role="alert"><strong>Revisa estos datos para guardar el equipo:</strong><ul class="mb-0">@foreach ($errors->getBag('equipo')->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>
                            @endif
                            <div class="col-12">
                                <div class="notify-banner d-flex align-items-start gap-2">
                                    <span class="notify-banner-icon"><i class="bi bi-envelope"></i></span>
                                    <div class="flex-grow-1">
                                        <div class="notify-banner-title">Notificación automática por correo</div>
                                        <div class="notify-banner-text mb-2">Selecciona a quién avisar al guardar este equipo:</div>
                                        <div class="d-flex flex-wrap gap-3 mb-2" id="notificarAContainer">
                                            @forelse ($notificationEmails as $notifEmail)
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="notificar_a[]" value="{{ $notifEmail->email }}" id="notificar_a_{{ $notifEmail->id }}" checked>
                                                    <label class="form-check-label" for="notificar_a_{{ $notifEmail->id }}" title="{{ $notifEmail->descripcion }}">
                                                        {{ $notifEmail->email }}
                                                    </label>
                                                </div>
                                            @empty
                                                <span class="text-muted small">Aún no hay destinatarios configurados. Agrega uno abajo.</span>
                                            @endforelse
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-primary" id="openNotificationEmailsModal">+ Agregar otro destinatario</button>
                                        <div class="form-text mt-2">Para crear un correo nuevo, usa el formulario de correos de notificación.</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <h6 class="fw-bold text-uppercase text-muted small mb-2">Identificación</h6>
                                <div class="detail-item mb-3">
                                    <label for="equipoFormFotos" class="form-label fw-semibold"><i class="bi bi-images me-2" aria-hidden="true"></i>Adjuntar fotos del equipo</label>
                                    <input type="file" id="equipoFormFotos" name="fotos[]" class="form-control" accept="image/jpeg,image/png,image/webp" multiple aria-describedby="equipoFormFotosHelp">
                                    <div class="form-text" id="equipoFormFotosHelp">Opcional. Puedes agregar fotos en varias selecciones y quitar cualquiera antes de guardar. Hasta 10 fotos en total, de 5 MB cada una. Las fotos existentes se conservan.</div>
                                    <div class="equipo-photo-grid mt-3" id="equipoFormFotosPreview" aria-live="polite"></div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="codigo_inventario">Código inventario</label>
                                <input type="text" class="form-control" id="codigo_inventario" readonly>
                                <div class="form-text">Se genera automáticamente según el tipo seleccionado.</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="asignado_a">Asignado a</label>
                                <input type="text" class="form-control" name="asignado_a" id="asignado_a">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="ex_equipo_de">Ex equipo de</label>
                                <input type="text" class="form-control" name="ex_equipo_de" id="ex_equipo_de" maxlength="255" placeholder="Nombre del responsable anterior">
                                <div class="form-text">Puedes corregir este dato. Al reasignar, se actualizará con el responsable saliente.</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="tipo">Tipo</label>
                                <select class="form-select" name="tipo" id="tipo" required>
                                    <option value="Computador">Computador</option>
                                    <option value="Telefono">Telefono</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="departamento_choice">Departamento</label>
                                <select class="form-select spec-choice" id="departamento_choice" data-field="departamento">
                                    <option value="">Sin departamento</option>
                                    @foreach ($departamentos as $departamento)
                                        <option value="{{ $departamento }}">{{ $departamento }}</option>
                                    @endforeach
                                    <option value="__otro__">Otro (agregar departamento)</option>
                                </select>
                                <input type="text" class="form-control mt-2 d-none" name="departamento" id="departamento" maxlength="255" placeholder="Nombre del nuevo departamento" aria-label="Nombre del nuevo departamento" readonly>
                                <div class="form-text">Al guardar el equipo, el nuevo departamento quedará disponible como sección.</div>
                            </div>
                            <input type="hidden" name="nombre" id="nombre">
                            <div class="col-md-3">
                                <label class="form-label" for="estado">Estado</label>
                                <select class="form-select" name="estado" id="estado" required>
                                    <option value="Excelente">Excelente</option>
                                    <option value="Bueno">Bueno</option>
                                    <option value="Regular">Regular</option>
                                    <option value="Malo">Malo</option>
                                    <option value="De Baja">De Baja</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="ubicacion">Ubicación</label>
                                <input type="text" class="form-control" name="ubicacion" id="ubicacion">
                            </div>
                            <div class="col-12">
                                <hr class="my-2">
                            </div>
                            <div class="col-12">
                                <h6 class="fw-bold text-uppercase text-muted small mb-2">Especificaciones</h6>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="marca_choice">Marca</label>
                                <select class="form-select spec-choice" id="marca_choice" data-field="marca" required>
                                    <option value="">Selecciona una marca...</option>
                                    @foreach ($specOptions['marca'] as $opcion)
                                        <option value="{{ $opcion }}">{{ $opcion }}</option>
                                    @endforeach
                                    <option value="__otro__">Otro (agregar nuevo)</option>
                                </select>
                                <input type="text" class="form-control mt-2 d-none" name="marca" id="marca" placeholder="Escribe la nueva marca" required readonly>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="modelo_choice">Modelo</label>
                                <select class="form-select spec-choice" id="modelo_choice" data-field="modelo">
                                    <option value="">Selecciona un modelo...</option>
                                    @foreach ($specOptions['modelo'] as $opcion)
                                        <option value="{{ $opcion }}">{{ $opcion }}</option>
                                    @endforeach
                                    <option value="__otro__">Otro (agregar nuevo)</option>
                                </select>
                                <input type="text" class="form-control mt-2 d-none" name="modelo" id="modelo" placeholder="Escribe el nuevo modelo" readonly>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="numero_serie">Nº Serie</label>
                                <input type="text" class="form-control" name="numero_serie" id="numero_serie">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="usuario_pc">Usuario PC</label>
                                <input type="text" class="form-control" name="usuario_pc" id="usuario_pc">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="procesador_choice">Procesador</label>
                                <select class="form-select spec-choice" id="procesador_choice" data-field="procesador">
                                    <option value="">Selecciona un procesador...</option>
                                    @foreach ($specOptions['procesador'] as $opcion)
                                        <option value="{{ $opcion }}">{{ $opcion }}</option>
                                    @endforeach
                                    <option value="__otro__">Otro (agregar nuevo)</option>
                                </select>
                                <input type="text" class="form-control mt-2 d-none" name="procesador" id="procesador" placeholder="Escribe el nuevo procesador" readonly>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="tipo_disco_duro_choice">Tipo disco duro</label>
                                <select class="form-select spec-choice" id="tipo_disco_duro_choice" data-field="tipo_disco_duro">
                                    <option value="">Selecciona un tipo...</option>
                                    @foreach ($specOptions['tipo_disco_duro'] as $opcion)
                                        <option value="{{ $opcion }}">{{ $opcion }}</option>
                                    @endforeach
                                    <option value="__otro__">Otro (agregar nuevo)</option>
                                </select>
                                <input type="text" class="form-control mt-2 d-none" name="tipo_disco_duro" id="tipo_disco_duro" placeholder="Escribe el nuevo tipo de disco" readonly>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="ram_instalada_choice">RAM instalada</label>
                                <select class="form-select spec-choice" id="ram_instalada_choice" data-field="ram_instalada">
                                    <option value="">Selecciona una RAM...</option>
                                    @foreach ($specOptions['ram_instalada'] as $opcion)
                                        <option value="{{ $opcion }}">{{ $opcion }}</option>
                                    @endforeach
                                    <option value="__otro__">Otro (agregar nuevo)</option>
                                </select>
                                <input type="text" class="form-control mt-2 d-none" name="ram_instalada" id="ram_instalada" placeholder="Escribe la nueva RAM" readonly>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="pantalla_externa">Pantalla externa</label>
                                <select class="form-select" name="pantalla_externa" id="pantalla_externa">
                                    <option value="">--</option>
                                    <option value="SI">SI</option>
                                    <option value="SI2">SI, 2</option>
                                    <option value="NO">NO</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <hr class="my-2">
                            </div>
                            <div class="col-12">
                                <h6 class="fw-bold text-uppercase text-muted small mb-2">Monitor y periféricos</h6>
                            </div>
                            <div class="col-12">
                                <div id="monitor1_fields" class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label" for="marca_monitor">Marca monitor</label>
                                        <input type="text" class="form-control" name="marca_monitor" id="marca_monitor">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="modelo_monitor">Modelo monitor</label>
                                        <input type="text" class="form-control" name="modelo_monitor" id="modelo_monitor">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="numero_serie_monitor">Nº Serie monitor</label>
                                        <input type="text" class="form-control" name="numero_serie_monitor" id="numero_serie_monitor">
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div id="monitor2_fields" class="row g-3 d-none mt-3">
                                    <div class="col-md-4">
                                        <label class="form-label" for="marca_monitor2">Marca monitor 2</label>
                                        <input type="text" class="form-control" name="marca_monitor2" id="marca_monitor2">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="modelo_monitor2">Modelo monitor 2</label>
                                        <input type="text" class="form-control" name="modelo_monitor2" id="modelo_monitor2">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="numero_serie_monitor2">Nº Serie monitor 2</label>
                                        <input type="text" class="form-control" name="numero_serie_monitor2" id="numero_serie_monitor2">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="teclado">Teclado</label>
                                <select class="form-select" name="teclado" id="teclado">
                                    <option value="">--</option>
                                    <option value="SI">SI</option>
                                    <option value="NO">NO</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="mouse">Mouse</label>
                                <select class="form-select" name="mouse" id="mouse">
                                    <option value="">--</option>
                                    <option value="SI">SI</option>
                                    <option value="NO">NO</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="base_notebook">Base notebook</label>
                                <select class="form-select" name="base_notebook" id="base_notebook">
                                    <option value="">--</option>
                                    <option value="SI">SI</option>
                                    <option value="NO">NO</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="onedrive_funcionando">OneDrive funciona</label>
                                <select class="form-select" name="onedrive_funcionando" id="onedrive_funcionando">
                                    <option value="">--</option>
                                    <option value="SI">SI</option>
                                    <option value="NO">NO</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="respaldo_onedrive">Respaldo OneDrive</label>
                                <select class="form-select" name="respaldo_onedrive" id="respaldo_onedrive">
                                    <option value="">--</option>
                                    <option value="SI">SI</option>
                                    <option value="NO">NO</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="mantencion_realizada">Mantención realizada</label>
                                <select class="form-select" name="mantencion_realizada" id="mantencion_realizada">
                                    <option value="">--</option>
                                    <option value="SI">SI</option>
                                    <option value="NO">NO</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <hr class="my-2">
                            </div>
                            <div class="col-12">
                                <h6 class="fw-bold text-uppercase text-muted small mb-2">Valores y notas</h6>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="valoracion_equipo">Valoración equipo</label>
                                <input type="text" class="form-control" name="valoracion_equipo" id="valoracion_equipo" placeholder="$ 0">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="valoracion_monitor">Valoración monitor</label>
                                <input type="text" class="form-control" name="valoracion_monitor" id="valoracion_monitor" placeholder="$ 0">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="valoracion_equipo_actual">Valor actual</label>
                                <input type="text" class="form-control" name="valoracion_equipo_actual" id="valoracion_equipo_actual" placeholder="$ 0">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="observaciones">Observaciones</label>
                                <textarea class="form-control" name="observaciones" id="observaciones" rows="4"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 px-4 pb-4 pt-0">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary" id="equipoFormSubmitButton">Guardar equipo</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="widgetCatalogModal" tabindex="-1" aria-labelledby="widgetCatalogModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-0 px-4 pt-4 pb-2">
                    <div>
                        <div class="subtle-label">Panel personalizable</div>
                        <h5 class="modal-title fw-bold" id="widgetCatalogModalLabel">Agregar métrica / gráfico</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body px-4 pb-4">
                    <p class="subtle-label">Selecciona los paneles que quieres ver en tu dashboard. Se guardan automáticamente en este navegador.</p>
                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="widgetCatalogFilter">Ver opciones</label>
                            <select class="form-select" id="widgetCatalogFilter">
                                <option value="all">Todas</option>
                                <option value="summary">Resumen</option>
                                <option value="values">Valores</option>
                                <option value="status">Estado</option>
                                <option value="charts">Gráficos</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <div class="form-text">Filtra los paneles disponibles según lo que quieras ver.</div>
                        </div>
                    </div>
                    <div class="row g-2" id="widgetCatalogList"></div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4 pt-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="exportEquiposModal" tabindex="-1" aria-labelledby="exportEquiposModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <form id="exportEquiposForm" method="GET" action="{{ route('equipos.export') }}">
                    <input type="hidden" name="departamento" value="{{ $departamentoSeleccionado }}">
                    <input type="hidden" name="search" value="{{ $search }}">
                    <input type="hidden" name="estado" value="{{ $estadoSeleccionado }}">
                    <input type="hidden" name="tipo" value="{{ $tipoSeleccionado }}">
                    <div class="modal-header border-0 px-4 pt-4 pb-2">
                        <div>
                            <div class="subtle-label">Módulo de exportación</div>
                            <h5 class="modal-title fw-bold" id="exportEquiposModalLabel">Exportar equipos a Excel</h5>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body px-4 pb-4">
                        <h6 class="fw-bold text-uppercase text-muted small mb-2">Alcance de la exportación</h6>
                        <div class="d-flex flex-wrap gap-3 mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="scope" id="exportScopeFiltered" value="filtered" checked>
                                <label class="form-check-label" for="exportScopeFiltered">
                                    Solo los equipos filtrados en la vista actual ({{ $equipos->count() }})
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="scope" id="exportScopeAll" value="all">
                                <label class="form-check-label" for="exportScopeAll">Toda la base de datos</label>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label" for="exportSortBy">Ordenar por</label>
                                <select class="form-select" name="sort_by" id="exportSortBy">
                                    @foreach ($exportColumns as $key => $label)
                                        <option value="{{ $key }}" @selected($key === 'codigo_inventario')>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="exportSortDir">Sentido</label>
                                <select class="form-select" name="sort_dir" id="exportSortDir">
                                    <option value="asc">Ascendente</option>
                                    <option value="desc">Descendente</option>
                                </select>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold text-uppercase text-muted small mb-0">Columnas a incluir</h6>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="exportSelectAllColumns" checked>
                                <label class="form-check-label small" for="exportSelectAllColumns">Seleccionar todo</label>
                            </div>
                        </div>
                        <div class="row g-2" id="exportColumnsList">
                            @foreach ($exportColumns as $key => $label)
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input
                                            class="form-check-input export-column-checkbox"
                                            type="checkbox"
                                            name="columns[]"
                                            value="{{ $key }}"
                                            id="export_col_{{ $key }}"
                                            @checked(! in_array($key, ['observaciones', 'updated_at', 'created_at'], true))>
                                        <label class="form-check-label small" for="export_col_{{ $key }}">{{ $label }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="modal-footer border-0 px-4 pb-4 pt-0">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary" id="exportEquiposSubmitButton">
                            <i class="bi bi-download"></i> Generar Excel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.querySelectorAll('form[method="POST"]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (event.defaultPrevented || !form.checkValidity()) return;
                const button = form.querySelector('button[type="submit"]');
                if (button) { button.setAttribute('aria-busy', 'true'); button.disabled = true; }
            });
        });
        window.addEventListener('pageshow', () => {
            document.querySelectorAll('button[aria-busy="true"]').forEach((button) => {
                button.removeAttribute('aria-busy'); button.disabled = false;
            });
        });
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
                    // Ignorar si el navegador bloquea almacenamiento local.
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

        const detailModal = document.getElementById('equipoDetailModal');
        const formModalElement = document.getElementById('equipoFormModal');
        const equipoForm = document.getElementById('equipoForm');
        const formTitle = document.getElementById('equipoFormModalLabel');
        const formSubtitle = document.getElementById('equipoFormSubtitle');
        const formSubmitButton = document.getElementById('equipoFormSubmitButton');
        const formMethod = document.getElementById('equipoFormMethod');
        const tipoSelect = document.getElementById('tipo');
        const codigoInventarioInput = document.getElementById('codigo_inventario');
        const updateBaseUrl = @json(url('/equipos'));
        const reasignarModal = document.getElementById('reasignarEquipoModal');
        const reasignarSelect = document.getElementById('reasignarEquipoSelect');
        const syncReasignacion = () => {
            if (!reasignarSelect) return;
            const option = reasignarSelect.selectedOptions[0];
            document.getElementById('reasignarResponsableActual').textContent = reasignarSelect.value ? (option.dataset.responsable || 'Sin responsable') : 'Selecciona un equipo';
            document.getElementById('reasignarEquipoForm').action = reasignarSelect.value ? `${updateBaseUrl}/${reasignarSelect.value}/reasignar` : '';
            document.getElementById('confirmarReasignacion').disabled = !reasignarSelect.value;
        };
        reasignarSelect?.addEventListener('change', syncReasignacion);
        reasignarModal?.addEventListener('show.bs.modal', (event) => {
            if (event.relatedTarget) {
                reasignarSelect.value = event.relatedTarget.dataset.equipoId || '';
                document.getElementById('nuevoResponsable').value = '';
            }
            syncReasignacion();
        });
        @if ($errors->getBag('reasignacion')->any())
            if (reasignarModal) bootstrap.Modal.getOrCreateInstance(reasignarModal).show();
        @endif
        const generatedCodes = @json($generatedCodes);
        let currentEquipo = null;
        let pendingEquipoForForm = null;

        const formFields = [
            'asignado_a', 'ex_equipo_de', 'departamento', 'estado', 'ubicacion', 'marca', 'modelo',
            'numero_serie', 'usuario_pc', 'procesador', 'tipo_disco_duro', 'ram_instalada', 'pantalla_externa',
            'marca_monitor', 'modelo_monitor', 'numero_serie_monitor',
            'marca_monitor2', 'modelo_monitor2', 'numero_serie_monitor2',
            'teclado', 'mouse', 'base_notebook',
            'onedrive_funcionando', 'respaldo_onedrive', 'mantencion_realizada',
            'valoracion_equipo', 'valoracion_monitor', 'valoracion_equipo_actual', 'observaciones'
        ];

        const pantallaExternaSelect = document.getElementById('pantalla_externa');
        const monitor1Fields = document.getElementById('monitor1_fields');
        const monitor2Fields = document.getElementById('monitor2_fields');

        const normalizePantallaExternaValue = (value) => {
            if (value === null || value === undefined) {
                return '';
            }

            const normalized = String(value).trim().toUpperCase().replace(/\s+/g, '').replace(',', '');

            if (normalized === 'SI2') {
                return 'SI2';
            }

            return ['SI', 'NO'].includes(normalized) ? normalized : '';
        };

        const toggleMonitorFields = () => {
            const value = normalizePantallaExternaValue(pantallaExternaSelect?.value ?? '');
            monitor1Fields.classList.toggle('d-none', !['SI', 'SI2'].includes(value));
            monitor2Fields.classList.toggle('d-none', value !== 'SI2');
        };

        pantallaExternaSelect?.addEventListener('change', toggleMonitorFields);


        const specFields = ['departamento', 'marca', 'modelo', 'procesador', 'tipo_disco_duro', 'ram_instalada'];

        const syncSpecField = (field, value) => {
            const select = document.getElementById(`${field}_choice`);
            const input = document.getElementById(field);

            if (!select || !input) {
                return;
            }

            if (field === 'departamento') { input.required = false; }
            const val = value ? String(value) : '';
            const existe = Array.from(select.options).some((option) => option.value !== '' && option.value !== '__otro__' && option.value === val);

            if (val !== '' && existe) {
                select.value = val;
                input.value = val;
                input.readOnly = true;
                input.classList.add('d-none');
            } else if (val !== '') {
                select.value = '__otro__';
                input.value = val;
                input.readOnly = false;
                input.classList.remove('d-none');
            } else {
                select.value = '';
                input.value = '';
                input.readOnly = true;
                input.classList.add('d-none');
            }
        };

        specFields.forEach((field) => {
            const select = document.getElementById(`${field}_choice`);
            const input = document.getElementById(field);

            if (!select || !input) {
                return;
            }

            select.addEventListener('change', function () {
                if (field === 'departamento') { input.required = this.value === '__otro__'; }
                if (this.value === '__otro__') {
                    input.value = '';
                    input.readOnly = false;
                    input.classList.remove('d-none');
                    input.focus();
                } else {
                    input.value = this.value;
                    input.readOnly = true;
                    input.classList.add('d-none');
                }
            });
        });

        const formatValue = (value) => value && String(value).trim() !== '' ? value : '—';
        const formatBoolean = (value) => {
            if (value === 'SI' || value === 'SI2') {
                return value === 'SI2' ? 'Sí, 2' : 'Sí';
            }

            return value === 'NO' ? 'No' : '—';
        };
        const formatMoney = (value, rawMoney) => {
            if (rawMoney && String(rawMoney).trim() !== '') {
                return rawMoney;
            }

            if (!value || String(value).trim() === '') {
                return '—';
            }

            const numeric = Number(value);

            if (Number.isNaN(numeric)) {
                return value;
            }

            return '$ ' + new Intl.NumberFormat('es-CL').format(numeric);
        };

        const getModal = (element) => bootstrap.Modal.getOrCreateInstance(element);

        const openNotificationEmailsModal = document.getElementById('openNotificationEmailsModal');
        const notificationEmailsModal = document.getElementById('notificationEmailsModal');
        let returnToEquipoFormAfterNotification = false;

        if (openNotificationEmailsModal && notificationEmailsModal) {
            openNotificationEmailsModal.addEventListener('click', () => {
                returnToEquipoFormAfterNotification = formModalElement?.classList.contains('show') ?? false;

                if (returnToEquipoFormAfterNotification && formModalElement) {
                    const formModal = getModal(formModalElement);

                    formModalElement.addEventListener('hidden.bs.modal', function openNotificationAfterFormHides() {
                        formModalElement.removeEventListener('hidden.bs.modal', openNotificationAfterFormHides);
                        getModal(notificationEmailsModal).show();

                        setTimeout(() => {
                            document.getElementById('notificationEmailInput')?.focus();
                        }, 150);
                    }, { once: true });

                    formModal.hide();
                    return;
                }

                getModal(notificationEmailsModal).show();

                setTimeout(() => {
                    document.getElementById('notificationEmailInput')?.focus();
                }, 150);
            });
        }

        if (notificationEmailsModal) {
            notificationEmailsModal.addEventListener('hidden.bs.modal', () => {
                if (returnToEquipoFormAfterNotification && formModalElement) {
                    returnToEquipoFormAfterNotification = false;
                    getModal(formModalElement).show();
                }
            });
        }

        @if ($errors->any())
            if (notificationEmailsModal) {
                getModal(notificationEmailsModal).show();
            }
        @endif

        const syncTipoState = (tipo, allowChange = true) => {
            if (tipoSelect) {
                tipoSelect.value = tipo;
                tipoSelect.disabled = false;
            }

            if (codigoInventarioInput) {
                codigoInventarioInput.value = generatedCodes[tipo] || generatedCodes.Computador;
            }
        };

        const syncNombreFromAsignado = () => {
            const asignadoInput = document.getElementById('asignado_a');

            if (!asignadoInput || !equipoForm.elements.nombre) {
                return;
            }

            if (!equipoForm.elements.nombre.value || equipoForm.dataset.syncName !== 'manual') {
                equipoForm.elements.nombre.value = asignadoInput.value;
            }
        };

        const resetEquipoForm = () => {
            equipoForm.reset();
            clearFormPhotoPreview();
            document.getElementById('equipoFormFotos').setCustomValidity('');
            formMethod.value = 'POST';
            document.getElementById('equipoFormId').value = '';
            equipoForm.action = @json(route('equipos.store'));
            formTitle.textContent = 'Agregar equipo';
            formSubtitle.textContent = 'Nuevo registro';
            formSubmitButton.textContent = 'Guardar equipo';
            syncTipoState('Computador', true);
            equipoForm.dataset.syncName = 'auto';
            document.getElementById('estado').value = 'Bueno';
            document.getElementById('nombre').value = '';
            toggleMonitorFields();
            const departamentoActual = @json($departamentoSeleccionado);
            specFields.forEach((field) => syncSpecField(field, field === 'departamento' && departamentoActual !== '__sin_departamento__' ? departamentoActual : ''));
        };

        const fillEquipoForm = (equipo) => {
            resetEquipoForm();

            if (!equipo) {
                return;
            }

            formMethod.value = 'PUT';
            document.getElementById('equipoFormId').value = equipo.id;
            equipoForm.action = `${updateBaseUrl}/${equipo.id}`;
            formTitle.textContent = 'Editar equipo';
            formSubtitle.textContent = equipo.codigo || 'Registro existente';
            formSubmitButton.textContent = 'Actualizar equipo';
            syncTipoState(equipo.tipo || 'Computador', false);
            equipoForm.dataset.syncName = 'auto';

            formFields.forEach((fieldName) => {
                const input = equipoForm.elements[fieldName];

                if (input) {
                    input.value = fieldName === 'pantalla_externa' ? normalizePantallaExternaValue(equipo[fieldName]) : (equipo[fieldName] ?? '');
                }
            });

            specFields.forEach((field) => syncSpecField(field, equipo[field]));

            if (codigoInventarioInput) {
                codigoInventarioInput.value = equipo.codigo || '';
            }

            if (equipoForm.elements.nombre) {
                equipoForm.elements.nombre.value = equipo.nombre ?? equipo.asignado_a ?? '';
            }

            toggleMonitorFields();
        };

        const openEquipoForm = (equipo = null) => {
            currentEquipo = equipo;
            fillEquipoForm(equipo);
            getModal(formModalElement).show();
        };

        if (document.getElementById('newEquipoButton')) {
            document.getElementById('newEquipoButton').addEventListener('click', function () {
                openEquipoForm(null);
            });
        }

        if (tipoSelect) {
            tipoSelect.addEventListener('change', function () {
                syncTipoState(this.value, true);
                syncNombreFromAsignado();
            });
        }

        const asignadoInput = document.getElementById('asignado_a');

        if (asignadoInput) {
            asignadoInput.addEventListener('input', syncNombreFromAsignado);
        }

        document.querySelectorAll('.open-equipo-form').forEach((button) => {
            button.addEventListener('click', function () {
                openEquipoForm(JSON.parse(this.getAttribute('data-equipo')));
            });
        });

        const deleteEquipoForm = document.getElementById('deleteEquipoForm');

        document.querySelectorAll('.delete-equipo-btn').forEach((button) => {
            button.addEventListener('click', function () {
                const id = this.getAttribute('data-id');
                const nombre = this.getAttribute('data-nombre') || 'este equipo';

                if (!confirm(`¿Seguro que deseas eliminar "${nombre}"? Esta acción no se puede deshacer y se notificará por correo a los destinatarios configurados.`)) {
                    return;
                }

                deleteEquipoForm.action = `${updateBaseUrl}/${id}`;
                deleteEquipoForm.submit();
            });
        });

        const editFromDetailButton = document.getElementById('editFromDetailButton');

        const photoGallery = document.getElementById('equipoPhotosGallery');
        const formPhotoPicker = window.createEquipoPhotoPicker(
            document.getElementById('equipoFormFotos'),
            document.getElementById('equipoFormFotosPreview'),
            () => 10 - (currentEquipo?.fotos?.length || 0)
        );
        const clearFormPhotoPreview = () => formPhotoPicker.clear();
        const photoForm = document.getElementById('equipoPhotosForm');
        const photoFiles = document.getElementById('equipoPhotoFiles');
        const photoPreview = document.getElementById('equipoPhotoPreview');
        const detailPhotoPicker = window.createEquipoPhotoPicker(
            photoFiles, photoPreview, () => 10 - (currentEquipo?.fotos?.length || 0)
        );
        const clearPhotoPreviews = () => detailPhotoPicker.clear();
        const renderEquipoPhotos = (equipo) => {
            clearPhotoPreviews();
            photoForm?.reset();
            photoFiles?.setCustomValidity('');
            photoGallery.replaceChildren();
            const photos = equipo.fotos || [];
            document.getElementById('equipoPhotosCount').textContent = `${photos.length} / 10 fotos`;
            if (photoForm) {
                photoForm.action = `${updateBaseUrl}/${equipo.id}/fotos`;
                photoForm.hidden = photos.length >= 10;
            }
            if (!photos.length) {
                const empty = document.createElement('p');
                empty.className = 'small text-muted mb-0';
                empty.textContent = 'Este equipo aún no tiene fotos.';
                photoGallery.append(empty);
            }
            photos.forEach((photo, index) => {
                const card = document.createElement('div');
                const link = document.createElement('a');
                link.href = photo.url;
                link.target = '_blank';
                link.rel = 'noopener';
                link.setAttribute('aria-label', `Ampliar foto ${index + 1} de ${equipo.codigo} (abre otra pestaña)`);
                const img = document.createElement('img');
                img.src = photo.url;
                img.alt = `Foto ${index + 1} de ${equipo.codigo}`;
                img.loading = 'lazy';
                link.append(img);
                card.append(link);
                if (photoForm) {
                    const removeForm = document.createElement('form');
                    removeForm.method = 'POST';
                    removeForm.action = photo.delete_url;
                    for (const [name, value] of [['_token', photoForm.querySelector('[name="_token"]').value], ['_method', 'DELETE']]) {
                        const input = document.createElement('input');
                        input.type = 'hidden'; input.name = name; input.value = value;
                        removeForm.append(input);
                    }
                    const button = document.createElement('button');
                    button.type = 'submit'; button.className = 'btn btn-sm btn-outline-danger mt-2';
                    button.textContent = 'Eliminar foto';
                    button.setAttribute('aria-label', `Eliminar foto ${index + 1}`);
                    removeForm.append(button);
                    removeForm.addEventListener('submit', (event) => { if (!confirm('¿Eliminar esta foto del equipo?')) event.preventDefault(); });
                    card.append(removeForm);
                }
                photoGallery.append(card);
            });
        };

        if (detailModal) {
            detailModal.addEventListener('hidden.bs.modal', function () {
                if (pendingEquipoForForm) {
                    openEquipoForm(pendingEquipoForForm);
                    pendingEquipoForForm = null;
                }
            });

            detailModal.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                const equipo = JSON.parse(button.getAttribute('data-equipo'));

                currentEquipo = equipo;

                renderEquipoPhotos(equipo);

                document.getElementById('equipoDetailModalLabel').textContent = formatValue(equipo.codigo);
                document.getElementById('detailCodigo').textContent = formatValue(equipo.codigo);
                document.getElementById('detailNombre').textContent = equipo.asignado_a || 'Sin asignar';
                document.getElementById('detailExEquipoDe').textContent = equipo.ex_equipo_de || 'Sin registro anterior';
                document.getElementById('detailCategoriaTipo').textContent = `${formatValue(equipo.categoria)} / ${formatValue(equipo.tipo)}`;
                document.getElementById('detailEstado').textContent = formatValue(equipo.estado);
                document.getElementById('detailMarcaModelo').textContent = `${formatValue(equipo.marca)} ${formatValue(equipo.modelo)}`;
                document.getElementById('detailSerie').textContent = formatValue(equipo.numero_serie);
                document.getElementById('detailUsuarioPc').textContent = formatValue(equipo.usuario_pc);
                document.getElementById('detailProcesador').textContent = formatValue(equipo.procesador);
                document.getElementById('detailDisco').textContent = formatValue(equipo.tipo_disco_duro);
                document.getElementById('detailRam').textContent = formatValue(equipo.ram_instalada);
                document.getElementById('detailPantallaExterna').textContent = formatBoolean(equipo.pantalla_externa);
                const mon1 = [equipo.marca_monitor, equipo.modelo_monitor, equipo.numero_serie_monitor].filter(value => value && String(value).trim() !== '').join(' / ');
                const mon2 = [equipo.marca_monitor2, equipo.modelo_monitor2, equipo.numero_serie_monitor2].filter(value => value && String(value).trim() !== '').join(' / ');
                let monitorText = mon1 || '—';
                if (mon2) {
                    monitorText += ' | Monitor 2: ' + mon2;
                }
                document.getElementById('detailMonitor').textContent = monitorText;
                document.getElementById('detailPerifericos').textContent = `Teclado: ${formatBoolean(equipo.teclado)} | Mouse: ${formatBoolean(equipo.mouse)} | Base: ${formatBoolean(equipo.base_notebook)}`;
                document.getElementById('detailOneDrive').textContent = `Funciona: ${formatBoolean(equipo.onedrive_funcionando)} | Respaldo: ${formatBoolean(equipo.respaldo_onedrive)}`;
                document.getElementById('detailReasignado').textContent = formatValue(equipo.equipo_reasignado_a);
                document.getElementById('detailValorEquipo').textContent = formatMoney(equipo.valoracion_equipo, equipo.valoracion_equipo);
                document.getElementById('detailValorMonitor').textContent = formatMoney(equipo.valoracion_monitor, equipo.valoracion_monitor);
                document.getElementById('detailCostoActual').textContent = formatMoney(equipo.valoracion_equipo_actual_numero, equipo.valoracion_equipo_actual);
                document.getElementById('detailMantencion').textContent = formatBoolean(equipo.mantencion_realizada);
                document.getElementById('detailUbicacion').textContent = formatValue(equipo.ubicacion);
                document.getElementById('detailDepartamento').textContent = equipo.departamento || 'Sin departamento';
                document.getElementById('detailObservaciones').textContent = formatValue(equipo.observaciones);
            });
        }

        if (editFromDetailButton) {
            editFromDetailButton.addEventListener('click', function () {
                if (!currentEquipo) {
                    return;
                }

                pendingEquipoForForm = currentEquipo;
                getModal(detailModal).hide();
            });
        }

        // ---- Dashboard din\u00e1mico (Gridstack): cat\u00e1logo de widgets, layout personalizable y m\u00e9tricas en vivo ----
        @if ($errors->getBag('equipo')->any() || ($errors->getBag('fotos')->any() && old('_method')))
            const previousEquipoData = @json(old());
            const previousEquipoButton = Array.from(document.querySelectorAll('.open-equipo-form')).find((button) => String(JSON.parse(button.dataset.equipo).id) === String(previousEquipoData._equipo_id));
            const previousEquipo = previousEquipoButton ? JSON.parse(previousEquipoButton.dataset.equipo) : null;
            openEquipoForm(previousEquipo);
            formFields.forEach((field) => { if (Object.prototype.hasOwnProperty.call(previousEquipoData, field) && equipoForm.elements[field]) equipoForm.elements[field].value = previousEquipoData[field] ?? ''; });
            specFields.forEach((field) => syncSpecField(field, previousEquipoData[field] ?? ''));
            if (previousEquipoData.tipo) tipoSelect.value = previousEquipoData.tipo;
            toggleMonitorFields();
        @endif

        const metricsGridEl = document.getElementById('metricsGrid');
        const dashboardCharts = {};
        const STORAGE_KEY = @json('pcgeek_dashboard_widgets_v1_' . (auth()->id() ?? 'guest'));
        const metricsEndpoint = @json(route('equipos.metrics'));
        const money = (value) => '$ ' + new Intl.NumberFormat('es-CL').format(Math.round(Number(value) || 0));

        let currentMetrics = {
            total: @json((int) $totalEquipos),
            excelentes: @json((int) $excelentes),
            buenos: @json((int) $buenos),
            revision: @json((int) $revision),
            computadores: @json((int) $computadores),
            telefonos: @json((int) $telefonos),
            valor_total: @json((float) $valorTotal),
            valor_actual: @json((float) $valorActual),
            tipos: @json($tiposData),
            actualizado: @json(now()->format('d/m/Y H:i:s')),
        };

        const WIDGET_CATALOG = {
            'total-equipos': { group: 'summary', title: 'Total equipos', description: 'Registros cargados en la base', colorClass: 'stat-total', w: 3, h: 2, value: (d) => d.total, footnote: 'Registros cargados en la base' },
            'valor-inventario': { group: 'values', title: 'Valor actual', description: 'Suma del costo actual de todos los equipos', colorClass: 'stat-total', w: 3, h: 2, value: (d) => money(d.valor_actual), footnote: 'Costo actual del inventario' },
            'valor-total': { group: 'values', title: 'Valor total', description: 'Suma del valor de adquisición de todos los equipos', colorClass: 'stat-total', w: 3, h: 2, value: (d) => money(d.valor_total), footnote: 'Valor total de compra' },
            'excelentes': { group: 'status', title: 'Excelente', description: 'Equipos en estado \u00f3ptimo', colorClass: 'stat-ok', w: 3, h: 2, value: (d) => d.excelentes, footnote: 'Estado \u00f3ptimo' },
            'buenos': { group: 'status', title: 'Bueno', description: 'Equipos operativos', colorClass: 'stat-good', w: 3, h: 2, value: (d) => d.buenos, footnote: 'Operativo' },
            'revision': { group: 'status', title: 'Revisi\u00f3n / Baja', description: 'Equipos pendientes de evaluaci\u00f3n', colorClass: 'stat-review', w: 3, h: 2, value: (d) => d.revision, footnote: 'Pendiente de evaluaci\u00f3n' },
            'computadores': { group: 'summary', title: 'Computadores', description: 'Total de equipos principales', colorClass: 'stat-mini', w: 3, h: 2, value: (d) => d.computadores, footnote: 'Equipos principales' },
            'telefonos': { group: 'summary', title: 'Tel\u00e9fonos', description: 'Total de inventario m\u00f3vil', colorClass: 'stat-mini', w: 3, h: 2, value: (d) => d.telefonos, footnote: 'Inventario m\u00f3vil' },
            'promedio-valor': { group: 'values', title: 'Promedio de valor', description: 'Costo medio por registro', colorClass: 'stat-mini', w: 3, h: 2, value: (d) => money(d.total > 0 ? d.valor_actual / d.total : 0), footnote: 'Costo medio por registro' },
            'distribucion-tipo': { group: 'charts', title: 'Distribuci\u00f3n por tipo', description: 'Gr\u00e1fico de dona por tipo de equipo', type: 'chart', w: 6, h: 3 },
            'cobertura-estado': { group: 'charts', title: 'Cobertura de estado', description: 'Proporci\u00f3n Excelente / Bueno / Revisi\u00f3n', type: 'progress', w: 6, h: 3 },
        };

        const WIDGET_ICONS = { 'total-equipos': 'bi-pc-display', 'excelentes': 'bi-shield-check', 'buenos': 'bi-check-circle', 'revision': 'bi-tools', 'valor-inventario': 'bi-wallet2', 'valor-total': 'bi-cash-stack', 'computadores': 'bi-laptop', 'telefonos': 'bi-phone', 'promedio-valor': 'bi-calculator' };

        const DEFAULT_LAYOUT = [
            { id: 'total-equipos', x: 0, y: 0, w: 3, h: 2 },
            { id: 'excelentes', x: 3, y: 0, w: 3, h: 2 },
            { id: 'buenos', x: 6, y: 0, w: 3, h: 2 },
            { id: 'revision', x: 9, y: 0, w: 3, h: 2 },
            { id: 'valor-inventario', x: 0, y: 2, w: 3, h: 2 },
            { id: 'valor-total', x: 3, y: 2, w: 3, h: 2 },
            { id: 'computadores', x: 6, y: 2, w: 3, h: 2 },
            { id: 'telefonos', x: 9, y: 2, w: 3, h: 2 },
            { id: 'distribucion-tipo', x: 0, y: 4, w: 6, h: 3 },
            { id: 'cobertura-estado', x: 6, y: 4, w: 6, h: 3 },
        ];

        let dashboardGrid = null;

        const widgetContentHtml = (id) => {
            const def = WIDGET_CATALOG[id];

            if (!def) {
                return '';
            }

            if (def.type === 'chart') {
                return `
                    <div class="widget-card widget-light">
                        <button type="button" class="widget-remove" data-remove="${id}" title="Quitar panel" aria-label="Quitar ${def.title}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                        <div class="widget-label mb-2">${def.title}</div>
                        <div style="flex:1; min-height:0; position:relative;"><canvas role="img" aria-label="Distribución del inventario por tipo de equipo"></canvas></div>
                    </div>`;
            }

            if (def.type === 'progress') {
                return `
                    <div class="widget-card widget-light">
                        <button type="button" class="widget-remove" data-remove="${id}" title="Quitar panel" aria-label="Quitar ${def.title}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                        <div class="widget-label">${def.title}</div>
                        <div class="coverage-summary"><strong data-field="healthy-percent">0%</strong><span>en estado excelente o bueno</span></div>
                        <div class="progress" style="height:8px;" role="img" aria-label="Distribuci\u00f3n de estados">
                            <div class="progress-bar bg-success" data-field="bar-excelente" style="width:0%"></div>
                            <div class="progress-bar bg-info" data-field="bar-bueno" style="width:0%"></div>
                            <div class="progress-bar bg-warning" data-field="bar-revision" style="width:0%"></div>
                        </div>
                        <div class="coverage-legend">
                            <span><i class="legend-dot dot-excellent" aria-hidden="true"></i>Excelente <b data-field="count-excellent">0</b></span>
                            <span><i class="legend-dot dot-good" aria-hidden="true"></i>Bueno <b data-field="count-good">0</b></span>
                            <span><i class="legend-dot dot-review" aria-hidden="true"></i>Revisi\u00f3n / Baja <b data-field="count-review">0</b></span>
                        </div>
                        <span class="visually-hidden" data-field="total-label">0 total</span>
                    </div>`;
            }

            return `
                <div class="widget-card ${def.colorClass}" data-metric="${id}">
                    <button type="button" class="widget-remove" data-remove="${id}" title="Quitar panel" aria-label="Quitar ${def.title}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                    <div class="widget-topline"><span class="metric-icon"><i class="bi ${WIDGET_ICONS[id] || 'bi-bar-chart'}" aria-hidden="true"></i></span><div class="widget-label">${def.title}</div></div>
                    <div class="widget-value" data-field="value">\u2014</div>
                    <div class="widget-footnote">${def.footnote}</div>
                </div>`;
        };

        const renderTiposChart = (node) => {
            const canvasEl = node.querySelector('canvas');
            if (canvasEl) canvasEl.setAttribute('aria-label', Object.entries(currentMetrics.tipos || {}).map(([tipo, count]) => `${tipo}: ${count}`).join(', ') || 'Sin equipos');

            if (!canvasEl || typeof Chart === 'undefined') {
                return;
            }

            const labels = Object.keys(currentMetrics.tipos || {});
            const data = Object.values(currentMetrics.tipos || {});

            if (dashboardCharts['distribucion-tipo']) {
                dashboardCharts['distribucion-tipo'].data.labels = labels;
                dashboardCharts['distribucion-tipo'].data.datasets[0].data = data;
                dashboardCharts['distribucion-tipo'].options.plugins.legend.labels.color = document.body.classList.contains('theme-dark') ? '#bccbda' : '#53647a';
                dashboardCharts['distribucion-tipo'].update();
                return;
            }

            dashboardCharts['distribucion-tipo'] = new Chart(canvasEl.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels,
                    datasets: [{
                        data,
                        backgroundColor: ['#0e9f95', '#5e79bb', '#d6a14a', '#cf6675', '#9c82ca', '#5bb5c4'],
                        borderWidth: 0,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 250 },
                    cutout: '76%',
                    plugins: { legend: { position: 'right', labels: { usePointStyle: true, boxWidth: 8, padding: 16, color: document.body.classList.contains('theme-dark') ? '#bccbda' : '#53647a' } } },
                },
            });
        };

        const updateWidgetDom = (id) => {
            const def = WIDGET_CATALOG[id];
            const node = metricsGridEl?.querySelector(`.grid-stack-item[gs-id="${id}"]`);

            if (!def || !node) {
                return;
            }

            if (def.type === 'chart') {
                renderTiposChart(node);
                return;
            }

            if (def.type === 'progress') {
                const total = currentMetrics.total || 0;
                const pct = (value) => total > 0 ? Math.round((value / total) * 100) : 0;

                node.querySelector('[data-field="bar-excelente"]').style.width = `${pct(currentMetrics.excelentes)}%`;
                node.querySelector('[data-field="bar-bueno"]').style.width = `${pct(currentMetrics.buenos)}%`;
                node.querySelector('[data-field="bar-revision"]').style.width = `${pct(currentMetrics.revision)}%`;
                node.querySelector('[data-field="total-label"]').textContent = `${total} total`;
                node.querySelector('[data-field="healthy-percent"]').textContent = `${pct(currentMetrics.excelentes + currentMetrics.buenos)}%`;
                node.querySelector('[data-field="count-excellent"]').textContent = currentMetrics.excelentes;
                node.querySelector('[data-field="count-good"]').textContent = currentMetrics.buenos;
                node.querySelector('[data-field="count-review"]').textContent = currentMetrics.revision;
                node.querySelector('.progress').setAttribute('aria-label', `Excelente: ${currentMetrics.excelentes}, Bueno: ${currentMetrics.buenos}, Revisi\u00f3n o baja: ${currentMetrics.revision}`);
                return;
            }

            const valueEl = node.querySelector('[data-field="value"]');

            if (valueEl) {
                valueEl.textContent = def.value(currentMetrics);
            }
        };

        const refreshAllWidgets = () => {
            metricsGridEl?.querySelectorAll('.grid-stack-item[gs-id]').forEach((node) => {
                updateWidgetDom(node.getAttribute('gs-id'));
            });

            const updatedAtEl = document.getElementById('metricsUpdatedAt');

            if (updatedAtEl) {
                updatedAtEl.textContent = `\u00b7 Actualizado ${currentMetrics.actualizado}`;
            }
        };

        themeToggle?.addEventListener('click', () => refreshAllWidgets());

        const loadStoredLayout = () => {
            try {
                const raw = localStorage.getItem(STORAGE_KEY);
                const parsed = raw ? JSON.parse(raw) : null;

                const layout = parsed?.layout;
                const previousDefault = ['total-equipos', 'excelentes', 'buenos', 'revision', 'valor-inventario', 'valor-total', 'computadores', 'telefonos', 'distribucion-tipo', 'cobertura-estado'];
                const isPreviousDefault = layout?.length === previousDefault.length && layout.every((item, index) =>
                    item.id === previousDefault[index] && item.x === (index < 8 ? (index % 4) * 3 : (index - 8) * 6)
                    && item.y === (index < 4 ? 0 : index < 8 ? 2 : 4) && item.w === (index < 8 ? 3 : 6) && item.h === (index < 8 ? 2 : 3));
                const isCompactDefault = layout?.length === 4 && layout.every((item, index) =>
                    item.id === previousDefault[index] && item.x === index * 3 && item.y === 0 && item.w === 3 && item.h === 2);
                return isPreviousDefault || isCompactDefault ? DEFAULT_LAYOUT : (layout?.length ? layout : null);
            } catch (error) {
                return null;
            }
        };

        const saveLayout = () => {
            if (!dashboardGrid) {
                return;
            }

            const layout = dashboardGrid.save(false)
                .filter((item) => item.id)
                .map((item) => ({ id: item.id, x: item.x, y: item.y, w: item.w, h: item.h }));

            try { localStorage.setItem(STORAGE_KEY, JSON.stringify({ layout })); } catch (_) {}
        };

        const syncCatalogCheckboxes = () => {
            document.querySelectorAll('.widget-catalog-checkbox').forEach((checkbox) => {
                const id = checkbox.getAttribute('data-widget-id');
                checkbox.checked = !!metricsGridEl?.querySelector(`.grid-stack-item[gs-id="${id}"]`);
            });
        };

        const addWidgetToGrid = (id, position = {}) => {
            const def = WIDGET_CATALOG[id];

            if (!def || !dashboardGrid || metricsGridEl?.querySelector(`.grid-stack-item[gs-id="${id}"]`)) {
                return;
            }

            dashboardGrid.addWidget({
                id,
                x: position.x,
                y: position.y,
                w: position.w ?? def.w,
                h: position.h ?? def.h,
                autoPosition: position.x === undefined,
                content: widgetContentHtml(id),
            });

            const node = metricsGridEl.querySelector(`.grid-stack-item[gs-id="${id}"]`);
            node?.setAttribute('tabindex', '0');
            node?.setAttribute('role', 'group');
            node?.setAttribute('aria-label', def.title);
            node?.setAttribute('aria-describedby', 'metricKeyboardHelp');

            updateWidgetDom(id);
        };

        const removeWidgetFromGrid = (id) => {
            const node = metricsGridEl?.querySelector(`.grid-stack-item[gs-id="${id}"]`);

            if (!node || !dashboardGrid) {
                return;
            }

            if (dashboardCharts[id]) {
                dashboardCharts[id].destroy();
                delete dashboardCharts[id];
            }

            dashboardGrid.removeWidget(node);
            saveLayout();
        };

        const populateWidgetCatalogModal = () => {
            const list = document.getElementById('widgetCatalogList');
            const filterSelect = document.getElementById('widgetCatalogFilter');

            if (!list) {
                return;
            }

            const selectedGroup = filterSelect?.value || 'all';
            const entries = Object.entries(WIDGET_CATALOG).filter(([, def]) => selectedGroup === 'all' || def.group === selectedGroup);

            list.innerHTML = entries.length ? entries.map(([id, def]) => `
                <div class="col-md-6">
                    <label class="widget-catalog-item w-100 mb-0" style="cursor:pointer;">
                        <input type="checkbox" class="form-check-input mt-1 widget-catalog-checkbox" data-widget-id="${id}">
                        <span>
                            <span class="d-block fw-semibold">${def.title}</span>
                            <span class="d-block small text-muted">${def.description ?? ''}</span>
                        </span>
                    </label>
                </div>
            `).join('') : `
                <div class="col-12 text-center text-muted py-3">No hay paneles en esta categoría.</div>
            `;

            list.querySelectorAll('.widget-catalog-checkbox').forEach((checkbox) => {
                checkbox.addEventListener('change', function () {
                    const id = this.getAttribute('data-widget-id');

                    if (this.checked) {
                        addWidgetToGrid(id);
                        saveLayout();
                    } else {
                        removeWidgetFromGrid(id);
                    }
                });
            });

            syncCatalogCheckboxes();

            if (filterSelect && !filterSelect.dataset.bound) {
                filterSelect.dataset.bound = '1';
                filterSelect.addEventListener('change', populateWidgetCatalogModal);
            }
        };

        if (metricsGridEl && typeof GridStack !== 'undefined') {
            dashboardGrid = GridStack.init({
                column: 12,
                cellHeight: 72,
                margin: 8,
                float: true,
                animate: true,
                // En pantallas angostas colapsa a 1 columna, apilando los widgets en orden.
                columnOpts: {
                    breakpoints: [
                        { w: 576, c: 1 },
                        { w: 992, c: 6 },
                    ],
                    layout: 'list',
                },
            }, metricsGridEl);

            const storedLayout = loadStoredLayout() || DEFAULT_LAYOUT;

            storedLayout.forEach((item) => {
                addWidgetToGrid(item.id, item);
            });

            refreshAllWidgets();

            dashboardGrid.on('change added removed', saveLayout);

            metricsGridEl.addEventListener('keydown', (event) => {
                if (!event.ctrlKey || !['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'].includes(event.key)) return;
                const node = event.target.closest('.grid-stack-item');
                const current = node?.gridstackNode;
                if (!current) return;
                event.preventDefault();
                const dx = event.key === 'ArrowRight' ? 1 : event.key === 'ArrowLeft' ? -1 : 0;
                const dy = event.key === 'ArrowDown' ? 1 : event.key === 'ArrowUp' ? -1 : 0;
                const columns = dashboardGrid.getColumn();
                dashboardGrid.update(node, event.shiftKey
                    ? { w: Math.max(1, Math.min(columns - current.x, current.w + dx)), h: Math.max(2, current.h + dy) }
                    : { x: Math.max(0, Math.min(columns - current.w, current.x + dx)), y: Math.max(0, current.y + dy) });
                saveLayout();
            });

            metricsGridEl.addEventListener('click', (event) => {
                const button = event.target.closest('.widget-remove');

                if (!button) {
                    return;
                }

                removeWidgetFromGrid(button.getAttribute('data-remove'));
                syncCatalogCheckboxes();
            });

            document.getElementById('widgetCatalogModal')?.addEventListener('show.bs.modal', populateWidgetCatalogModal);

            document.getElementById('resetWidgetsButton')?.addEventListener('click', () => {
                if (!confirm('\u00bfRestablecer el panel a la disposici\u00f3n predeterminada?')) {
                    return;
                }

                try { localStorage.removeItem(STORAGE_KEY); } catch (_) {}
                location.reload();
            });

            // Actualizaci\u00f3n reactiva: polling optimizado cada 20s respetando los filtros activos.
            setInterval(() => {
                const url = new URL(metricsEndpoint, window.location.origin);
                url.search = window.location.search;

                fetch(url, { headers: { Accept: 'application/json' } })
                    .then((response) => (response.ok ? response.json() : null))
                    .then((data) => {
                        if (!data) {
                            return;
                        }

                        currentMetrics = {
                            total: data.total,
                            excelentes: data.excelentes,
                            buenos: data.buenos,
                            revision: data.revision,
                            computadores: data.computadores,
                            telefonos: data.telefonos,
                            valor_total: data.valor_total,
                            valor_actual: data.valor_actual,
                            tipos: data.tipos,
                            actualizado: data.actualizado,
                        };

                        refreshAllWidgets();
                    })
                    .catch(() => {});
            }, 20000);
        }

        // ---- Exportaci\u00f3n a Excel: seleccionar todo/nada y validar al menos una columna ----
        const exportSelectAllColumns = document.getElementById('exportSelectAllColumns');
        const exportColumnCheckboxes = document.querySelectorAll('.export-column-checkbox');
        const exportForm = document.getElementById('exportEquiposForm');

        const syncExportColumns = () => {
            if (!exportSelectAllColumns) return;
            const selected = Array.from(exportColumnCheckboxes).filter((checkbox) => checkbox.checked).length;
            exportSelectAllColumns.checked = selected === exportColumnCheckboxes.length;
            exportSelectAllColumns.indeterminate = selected > 0 && selected < exportColumnCheckboxes.length;
        };

        exportSelectAllColumns?.addEventListener('change', function () {
            exportColumnCheckboxes.forEach((checkbox) => {
                checkbox.checked = this.checked;
            });
            syncExportColumns();
        });

        exportColumnCheckboxes.forEach((checkbox) => {
            checkbox.addEventListener('change', () => {
                syncExportColumns();
            });
        });
        syncExportColumns();

        exportForm?.addEventListener('submit', (event) => {
            const anyChecked = Array.from(exportColumnCheckboxes).some((checkbox) => checkbox.checked);

            if (!anyChecked) {
                event.preventDefault();
                alert('Selecciona al menos una columna para exportar.');
            }
        });
    </script>
</body>
</html>
