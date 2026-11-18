<x-app-layout brand="escanor">
    <x-slot name="title">Mi perfil | {{ config('app.name') }}</x-slot>
    @php($initials = \Illuminate\Support\Str::of($user->name)->squish()->explode(' ')->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode(''))
    <div class="account-profile mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
        <header class="profile-page-heading">
            <h1>Mi perfil</h1>
            <p>Tu información y la seguridad de tu cuenta, en un solo lugar.</p>
        </header>
        <div class="profile-layout">
            <aside class="profile-sidebar" aria-label="Tu cuenta">
                <div class="profile-identity">
                    <span class="profile-avatar" aria-hidden="true">{{ mb_strtoupper($initials) }}</span>
                    <h2>{{ $user->name }}</h2><p>{{ $user->email }}</p>
                </div>
                <nav class="profile-sections" aria-label="Secciones de tu perfil" x-data="{ active: window.location.hash || '#personal' }" @hashchange.window="active = window.location.hash || '#personal'">
                    @foreach(['personal' => ['user', 'Datos personales'], 'seguridad' => ['shield', 'Seguridad'], 'eliminar-cuenta' => ['trash', 'Eliminar cuenta']] as $target => [$icon, $label])
                        <a href="#{{ $target }}" :aria-current="active === '#{{ $target }}' ? 'location' : null"><x-rrhh.icon :name="$icon"/><span>{{ $label }}</span><x-rrhh.icon name="chevron" class="profile-nav-arrow h-4 w-4"/></a>
                    @endforeach
                </nav>
            </aside>
            <div class="profile-content">
                @include('profile.partials.update-profile-information-form')
                @include('profile.partials.update-password-form')
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
