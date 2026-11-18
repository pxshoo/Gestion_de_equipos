<!DOCTYPE html>
<html lang="{{ $brand === 'escanor' ? 'es' : str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? (request()->routeIs('rrhh.*') ? 'Recursos Humanos | '.config('rrhh.brand_name', 'Escanor') : config('app.name')) }}</title>
        @if($brand === 'escanor')
            <link rel="icon" type="image/png" href="{{ asset('images/rrhh/grupo-avanze-isotipo.png') }}">
        @else
            <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg?v=2') }}">
        @endif

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @include('layouts.theme-assets')
    </head>
    <body @class(['app-page account-page font-sans antialiased', 'hr-ui hr-escanor hr-admin' => $brand === 'escanor'])>
        @include('layouts.theme-init')
        @if($brand === 'escanor')
            @include('rrhh._page-loader')
        @endif
        <div class="min-h-screen bg-gray-100">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main data-motion-page>
                {{ $slot }}
            </main>
        </div>
        @stack('scripts')
    </body>
</html>
