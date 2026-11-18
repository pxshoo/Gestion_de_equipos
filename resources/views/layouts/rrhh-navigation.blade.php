@php($canManageHR = auth()->user()->puedeGestionarRRHH())
@php($navigationName = request()->routeIs('rrhh.*') ? config('rrhh.brand_name', 'Escanor') : config('app.name'))
@php($canManageEquipment = auth()->user()->puedeGestionarEquipos())
<nav aria-label="Navegación principal" class="hr-navigation"
    x-data="{ mobileOpen: false, accountOpen: false }"
    @keydown.escape.stop.prevent="if (accountOpen) { accountOpen = false; $refs.accountTrigger.focus(); } else if (mobileOpen) { mobileOpen = false; $refs.mobileTrigger.focus(); }"
    @resize.window="if (window.innerWidth >= 1024) mobileOpen = false; else accountOpen = false;">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex min-h-20 items-center gap-6">
            <a href="{{ route(auth()->user()->rutaDeInicio()) }}" data-motion-brand="escanor" class="hr-navigation-brand shrink-0" aria-label="{{ $navigationName }}, inicio">
                <img data-motion-brand-mark src="{{ asset('images/rrhh/grupo-avanze-isotipo.png') }}" alt="" width="242" height="210" class="h-11 w-auto">
                <span data-motion-brand-name class="text-xl font-bold tracking-tight">{{ $navigationName }}</span>
            </a>
            <div class="hidden items-center gap-2 lg:flex" aria-label="Secciones principales">
                @if(auth()->user()->puedeElegirPlataforma())<a href="{{ route('plataformas.index') }}" class="hr-navigation-link inline-flex" @if(request()->routeIs('plataformas.index')) aria-current="page" @endif><x-rrhh.icon name="dashboard"/><span>Plataformas</span></a>@endif
                @if($canManageHR)<a href="{{ route('rrhh.index') }}" class="hr-navigation-link inline-flex" @if(request()->routeIs('rrhh.*')) aria-current="page" @endif><x-rrhh.icon name="users"/><span>Recursos Humanos</span></a>@endif
            </div>
            <div class="ml-auto flex min-w-0 items-center gap-2 sm:gap-3">
                @if($canManageEquipment)
                    <a href="{{ route('dashboard') }}" class="hr-navigation-link hidden lg:inline-flex" title="Gestión de equipos" aria-label="Gestión de equipos"><x-rrhh.icon name="equipment"/><span class="hidden xl:inline">Gestión de equipos</span></a>
                @endif
                <button type="button" data-theme-switch aria-label="Cambiar tema" title="Cambiar tema" class="hr-navigation-icon-button inline-flex"><x-rrhh.icon name="theme"/></button>
                <div class="relative hidden lg:block" @click.outside="accountOpen = false">
                    <button x-ref="accountTrigger" type="button" @click="accountOpen = ! accountOpen" :aria-expanded="accountOpen" aria-expanded="false" aria-controls="rrhh-account-options" class="hr-navigation-account">
                        <span class="hr-navigation-avatar"><x-rrhh.icon name="user" class="h-4 w-4"/></span>
                        <span class="max-w-40 truncate" title="{{ auth()->user()->name }}">{{ auth()->user()->name }}</span>
                        <x-rrhh.icon name="chevron" class="h-4 w-4 shrink-0 transition-transform" ::class="{ 'rotate-180': accountOpen }"/>
                    </button>
                    <div id="rrhh-account-options" x-show="accountOpen" x-cloak x-transition.opacity.duration.150ms class="hr-navigation-dropdown" role="group" aria-label="Opciones de tu cuenta">
                        <p class="hr-navigation-account-name">{{ auth()->user()->name }}</p>
                        @if(auth()->user()->isSuperAdmin())<a href="{{ route('usuarios.index') }}" class="hr-navigation-menu-link"><x-rrhh.icon name="shield"/>Usuarios y accesos</a>@endif
                        <a href="{{ route('profile.edit') }}" class="hr-navigation-menu-link"><x-rrhh.icon name="user"/>Mi perfil</a>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button type="submit" class="hr-navigation-menu-link"><x-rrhh.icon name="logout"/>Cerrar sesión</button>
                        </form>
                    </div>
                </div>
                <button x-ref="mobileTrigger" type="button" @click="mobileOpen = ! mobileOpen" :aria-expanded="mobileOpen" aria-expanded="false" aria-controls="rrhh-mobile-navigation" :aria-label="mobileOpen ? 'Cerrar menú de navegación' : 'Abrir menú de navegación'" class="hr-navigation-icon-button inline-flex lg:hidden">
                    <x-rrhh.icon name="menu" x-show="! mobileOpen"/>
                    <x-rrhh.icon name="close" x-show="mobileOpen" x-cloak/>
                </button>
            </div>
        </div>
        <div id="rrhh-mobile-navigation" x-show="mobileOpen" x-cloak x-transition.opacity.duration.150ms class="hr-navigation-mobile lg:hidden">
            <div class="space-y-2 pb-4">
                @if(auth()->user()->puedeElegirPlataforma())<a href="{{ route('plataformas.index') }}" class="hr-navigation-link" @if(request()->routeIs('plataformas.index')) aria-current="page" @endif><x-rrhh.icon name="dashboard"/>Plataformas</a>@endif
                @if($canManageHR)<a href="{{ route('rrhh.index') }}" class="hr-navigation-link" @if(request()->routeIs('rrhh.*')) aria-current="page" @endif><x-rrhh.icon name="users"/>Recursos Humanos</a>@endif
                @if($canManageEquipment)
                    <a href="{{ route('dashboard') }}" class="hr-navigation-link"><x-rrhh.icon name="equipment"/>Gestión de equipos</a>
                @endif
            </div>
            <div class="hr-navigation-mobile-account">
                <p class="hr-navigation-account-name">{{ auth()->user()->name }}</p>
                @if(auth()->user()->isSuperAdmin())<a href="{{ route('usuarios.index') }}" class="hr-navigation-menu-link"><x-rrhh.icon name="shield"/>Usuarios y accesos</a>@endif
                <a href="{{ route('profile.edit') }}" class="hr-navigation-menu-link"><x-rrhh.icon name="user"/>Mi perfil</a>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button type="submit" class="hr-navigation-menu-link"><x-rrhh.icon name="logout"/>Cerrar sesión</button>
                </form>
            </div>
        </div>
    </div>
</nav>
