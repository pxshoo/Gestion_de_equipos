@php($homeUrl = route(auth()->user()?->rutaDeInicio() ?? 'login'))
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Acceso no disponible | {{ config('app.name') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/rrhh/grupo-avanze-isotipo.png') }}">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @include('layouts.theme-assets')
    </head>
    <body class="app-page account-page hr-ui hr-escanor hr-admin font-sans antialiased">
        @include('layouts.theme-init')
        <header class="hr-navigation">
            <div class="mx-auto flex min-h-20 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <a href="{{ $homeUrl }}" class="hr-navigation-brand" aria-label="{{ config('app.name') }}, inicio">
                    <img src="{{ asset('images/rrhh/grupo-avanze-isotipo.png') }}" alt="" width="242" height="210" class="h-11 w-auto">
                    <span class="text-xl font-bold tracking-tight">{{ config('app.name') }}</span>
                </a>
                <button type="button" data-theme-switch aria-label="Cambiar tema" title="Cambiar tema" class="hr-navigation-icon-button inline-flex"><x-rrhh.icon name="theme"/></button>
            </div>
        </header>
        <main class="platform-hub mx-auto flex min-h-[calc(100svh-80px)] max-w-3xl items-center px-4 py-12 sm:px-6 lg:px-8">
            <section class="platform-empty w-full" aria-labelledby="access-denied-title">
                <span class="platform-option-icon" aria-hidden="true"><x-rrhh.icon name="shield" class="h-7 w-7"/></span>
                <h1 id="access-denied-title">No tienes acceso a esta sección</h1>
                <p>Tu cuenta no tiene permiso para abrir esta página. Vuelve al inicio para continuar con las plataformas que tienes disponibles.</p>
                <p>Si necesitas este acceso, solicítalo al superadministrador.</p>
                <div class="platform-denied-actions">
                    <a href="{{ $homeUrl }}" class="platform-return-link"><x-rrhh.icon name="arrow" class="h-5 w-5 rotate-180"/>Volver al inicio</a>
                    @auth
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button type="submit" class="platform-signout-link">Cerrar sesión</button>
                        </form>
                    @endauth
                </div>
            </section>
        </main>
    </body>
</html>
