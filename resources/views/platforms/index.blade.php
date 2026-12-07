<x-app-layout brand="escanor">
    <x-slot name="title">Tus plataformas | {{ config('app.name') }}</x-slot>
    <div class="platform-hub mx-auto max-w-5xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
        @if($user->puedeElegirPlataforma())
            <header class="platform-hub-heading">
                <h1>¿Dónde quieres trabajar?</h1>
                <p>Hola, {{ \Illuminate\Support\Str::of($user->name)->squish()->before(' ') }}. Elige una plataforma para continuar. Puedes cambiar cuando lo necesites.</p>
            </header>
            <div class="platform-options">
                <a href="{{ route('dashboard') }}" class="platform-option" data-platform="equipment">
                    <span class="platform-option-icon"><x-rrhh.icon name="equipment" class="h-7 w-7"/></span>
                    <div><h2>Gestión de equipos</h2><p>Consulta el inventario, administra equipos y revisa sus asignaciones.</p></div>
                    <span class="platform-option-action">Ir a Gestión de equipos <x-rrhh.icon name="arrow" class="h-5 w-5"/></span>
                </a>
                <a href="{{ route('rrhh.index') }}" class="platform-option" data-platform="hr">
                    <span class="platform-option-icon"><x-rrhh.icon name="users" class="h-7 w-7"/></span>
                    <div><h2>Reclutamiento y selección</h2><p>Revisa postulaciones, conoce a los candidatos y da seguimiento a la selección.</p></div>
                    <span class="platform-option-action">Ir a Recursos Humanos <x-rrhh.icon name="arrow" class="h-5 w-5"/></span>
                </a>
            </div>
            <x-platform-features />
            @if($user->isSuperAdmin())
                <a href="{{ route('usuarios.index') }}" class="platform-admin-link"><x-rrhh.icon name="shield" class="h-5 w-5"/>Administrar usuarios y accesos<x-rrhh.icon name="arrow" class="h-4 w-4"/></a>
            @endif
        @else
            <section class="platform-empty" aria-labelledby="platform-empty-title">
                <span class="platform-option-icon"><x-rrhh.icon name="shield" class="h-7 w-7"/></span>
                <h1 id="platform-empty-title">Aún no tienes una plataforma asignada</h1>
                <p>Tu sesión está iniciada. Pide al superadministrador acceso a Gestión de equipos o Recursos Humanos.</p>
                <a href="{{ route('profile.edit') }}" class="platform-admin-link">Ver mi perfil<x-rrhh.icon name="arrow" class="h-4 w-4"/></a>
            </section>
        @endif
    </div>
</x-app-layout>
