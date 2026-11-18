<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Postula a nuestro equipo | {{ config('rrhh.brand_name', 'Escanor') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/rrhh/grupo-avanze-isotipo.png') }}">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @include('layouts.theme-assets')
    </head>
    <body class="app-page hr-ui hr-escanor hr-portal-page flex min-h-screen flex-col antialiased">
        @include('layouts.theme-init')
        @include('rrhh._page-loader')
        <a href="#postulacion" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 hr-button-primary">Ir al formulario de postulación</a>
        <div class="flex h-1 shrink-0" aria-hidden="true">@foreach(['#6b408e', '#b5212a', '#c94e1a', '#efb400', '#169fd1', '#06488f'] as $color)<span class="flex-1" style="background-color: {{ $color }}"></span>@endforeach</div>
        <header class="hr-portal-header shrink-0">
            <div class="mx-auto flex w-full max-w-screen-2xl items-center justify-between gap-4 px-5 py-4 sm:px-8">
                <a href="{{ route('rrhh.postular') }}" data-motion-brand="escanor" class="flex shrink-0 items-center gap-3 rounded-lg" aria-label="{{ config('rrhh.brand_name', 'Escanor') }}, portal de postulaciones"><img data-motion-brand-mark src="{{ asset('images/rrhh/grupo-avanze-isotipo.png') }}" alt="Logo de {{ config('rrhh.brand_name', 'Escanor') }}" width="242" height="210" class="h-10 w-auto rounded-md bg-white p-1 sm:h-11"><span data-motion-brand-name class="text-xl font-bold tracking-tight sm:text-2xl">{{ config('rrhh.brand_name', 'Escanor') }}</span></a>
                <div class="flex items-center gap-4">
                    <span class="hidden text-sm hr-muted sm:block">Portal de postulaciones</span>
                    <button type="button" data-theme-switch aria-label="Cambiar tema" class="hr-button-secondary !min-h-11 !px-3 !text-xs">Cambiar tema</button>
                </div>
            </div>
        </header>
        <main id="postulacion" data-motion-page class="hr-portal-main mx-auto w-full max-w-screen-2xl flex-1 px-5 py-6 sm:px-8 sm:py-8">{{ $slot }}</main>
        <footer class="mx-auto flex w-full max-w-screen-2xl shrink-0 flex-col justify-between gap-2 px-5 pb-4 text-xs hr-muted sm:flex-row sm:px-8">
            <p>{{ config('rrhh.brand_name', 'Escanor') }} · Trabaja con nosotros</p>
            <a href="{{ route('login') }}" class="rounded underline underline-offset-4">Acceso del equipo</a>
        </footer>
    </body>
</html>
