<section id="personal" class="profile-panel" aria-labelledby="profile-personal-title" tabindex="-1">
    <header class="profile-panel-heading">
        <span class="profile-section-icon" aria-hidden="true"><x-rrhh.icon name="user"/></span>
        <div><h2 id="profile-personal-title">Datos personales</h2><p>Así te identificas en {{ config('app.name') }}. Mantén tu nombre y correo actualizados.</p></div>
    </header>
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">@csrf</form>
    <form method="post" action="{{ route('profile.update') }}" class="profile-form">
        @csrf
        @method('patch')
        <div class="profile-fields">
            <div>
                <x-input-label for="name" value="Nombre"/>
                <x-text-input id="name" name="name" type="text" class="profile-input" :value="old('name', $user->name)" required autocomplete="name" :aria-invalid="$errors->has('name') ? 'true' : 'false'" :aria-describedby="$errors->has('name') ? 'profile-name-error' : null"/>
                <x-input-error id="profile-name-error" class="profile-field-error" :messages="$errors->get('name')"/>
            </div>
            <div>
                <x-input-label for="email" value="Correo electrónico"/>
                <x-text-input id="email" name="email" type="email" class="profile-input" :value="old('email', $user->email)" required autocomplete="username" :aria-invalid="$errors->has('email') ? 'true' : 'false'" :aria-describedby="$errors->has('email') ? 'profile-email-error' : null"/>
                <x-input-error id="profile-email-error" class="profile-field-error" :messages="$errors->get('email')"/>
                @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                    <div class="profile-verification">
                        <p>Tu correo no está verificado. <button form="send-verification" class="profile-text-link">Reenviar correo de verificación</button></p>
                        @if (session('status') === 'verification-link-sent')
                            <p role="status" class="profile-success">Enviamos un nuevo enlace de verificación a tu correo.</p>
                        @endif
                    </div>
                @endif
            </div>
        </div>
        <div class="profile-form-actions">
            <button type="submit" class="profile-button"><x-rrhh.icon name="check" class="h-4 w-4"/>Guardar datos</button>
            @if (session('status') === 'profile-updated')
                <p role="status" class="profile-success"><x-rrhh.icon name="check" class="h-4 w-4 shrink-0"/>Tus datos se guardaron correctamente.</p>
            @endif
        </div>
    </form>
</section>