<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg?v=2') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @include('layouts.theme-assets')
    </head>
    <body class="app-page guest-page font-sans text-gray-900 antialiased">
        @include('layouts.theme-init')
        <button type="button" class="app-theme-switch" data-theme-switch aria-label="Cambiar tema">Cambiar tema</button>
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100">
            <div>
                <a href="{{ route('login') }}" class="auth-brand block">
                    <img src="{{ asset('images/pc-logo.png') }}" alt="{{ config('app.name') }}" />
                    <span class="block mt-3 text-center text-xl font-semibold tracking-tight">{{ config('app.name') }}</span>
                </a>
            </div>

            <div data-motion-page class="auth-card w-full sm:max-w-md mt-6 px-6 py-4 bg-white shadow-md overflow-hidden sm:rounded-lg">
                {{ $slot }}
                <div class="mt-6 text-center text-sm">
                    <a href="{{ route('login') }}" class="underline text-gray-600">Volver al inicio de sesión</a>
                </div>
            </div>
        </div>
    </body>
</html>
