@php($escanorNavigation = ($brand ?? 'default') === 'escanor')
@if($escanorNavigation)
    @include('layouts.rrhh-navigation')
@else
<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    @if($escanorNavigation)
                        <a href="{{ route('rrhh.index') }}" data-motion-brand="escanor" class="flex items-center gap-2.5 rounded-lg" aria-label="{{ config('rrhh.brand_name', 'Escanor') }}, inicio de Recursos Humanos">
                            <img data-motion-brand-mark src="{{ asset('images/rrhh/grupo-avanze-isotipo.png') }}" alt="Logo de {{ config('rrhh.brand_name', 'Escanor') }}" width="242" height="210" class="h-10 w-auto rounded-md bg-white p-1">
                            <span data-motion-brand-name class="text-xl font-bold tracking-tight">{{ config('rrhh.brand_name', 'Escanor') }}</span>
                        </a>
                    @else
                        <a href="{{ route(auth()->user()->rutaDeInicio()) }}" class="inline-flex items-center gap-3"><img class="account-logo" src="{{ asset('images/pc-logo.png') }}" alt=""><span class="text-lg font-semibold tracking-tight">{{ config('app.name') }}</span></a>
                    @endif
                </div>

                <!-- Navigation Links -->
                <div @class(['hidden space-x-8', 'lg:-my-px lg:ms-8 lg:flex' => $escanorNavigation, 'sm:-my-px sm:ms-10 sm:flex' => ! $escanorNavigation])>
                    @if(auth()->user()->puedeGestionarEquipos())<x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>@endif
                    @if (auth()->user()->puedeGestionarRRHH())
                        <x-nav-link :href="route('rrhh.index')" :active="request()->routeIs('rrhh.*')" :aria-current="request()->routeIs('rrhh.*') ? 'page' : null">Recursos Humanos</x-nav-link>
                    @endif
                </div>
            </div>

            <button type="button" class="app-theme-switch my-3" data-theme-switch aria-label="Cambiar tema">Cambiar tema</button>
            <!-- Settings Dropdown -->
            <div @class(['hidden items-center gap-5', 'lg:flex lg:ms-6' => $escanorNavigation, 'sm:flex sm:ms-6' => ! $escanorNavigation])>
                @if(auth()->user()->puedeElegirPlataforma())
                    <x-nav-link :href="route('plataformas.index')" :active="request()->routeIs('plataformas.index')" class="self-stretch whitespace-nowrap">Cambiar plataforma</x-nav-link>
                @endif
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Mi perfil') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Cerrar sesión') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div @class(['-me-2 flex items-center', 'lg:hidden' => $escanorNavigation, 'sm:hidden' => ! $escanorNavigation])>
                <button @click="open = ! open" :aria-expanded="open" aria-controls="account-mobile-navigation" aria-label="Abrir menú de navegación" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div id="account-mobile-navigation" x-show="open" x-cloak data-motion-overlay
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-1"
        class="{{ $escanorNavigation ? 'lg:hidden' : 'sm:hidden' }}">
        <div class="pt-2 pb-3 space-y-1">
            @if(auth()->user()->puedeGestionarEquipos())<x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>@endif
            @if (auth()->user()->puedeGestionarRRHH())
                <x-responsive-nav-link :href="route('rrhh.index')" :active="request()->routeIs('rrhh.*')">Recursos Humanos</x-responsive-nav-link>
            @endif
            @if(auth()->user()->puedeElegirPlataforma())
                <x-responsive-nav-link :href="route('plataformas.index')" :active="request()->routeIs('plataformas.index')">Cambiar plataforma</x-responsive-nav-link>
            @endif
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Mi perfil') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Cerrar sesión') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
@endif
