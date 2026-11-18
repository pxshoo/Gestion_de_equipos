<section id="seguridad" class="profile-panel" aria-labelledby="profile-security-title" tabindex="-1">
    <header class="profile-panel-heading">
        <span class="profile-section-icon" aria-hidden="true"><x-rrhh.icon name="shield"/></span>
        <div><h2 id="profile-security-title">Cambiar contraseña</h2><p>Utiliza una contraseña larga y exclusiva para proteger tu cuenta.</p></div>
    </header>
    <form method="post" action="{{ route('password.update') }}" class="profile-form">
        @csrf
        @method('put')
        <div class="profile-current-password">
            <x-input-label for="update_password_current_password" value="Contraseña actual"/>
            <x-profile.password-input id="update_password_current_password" name="current_password" autocomplete="current-password" :invalid="$errors->updatePassword->has('current_password')" error-id="profile-current-password-error"/>
            <x-input-error id="profile-current-password-error" class="profile-field-error" :messages="$errors->updatePassword->get('current_password')"/>
        </div>
        <div class="profile-fields">
            <div>
                <x-input-label for="update_password_password" value="Nueva contraseña"/>
                <x-profile.password-input id="update_password_password" name="password" :invalid="$errors->updatePassword->has('password')" error-id="profile-new-password-error"/>
                <x-input-error id="profile-new-password-error" class="profile-field-error" :messages="$errors->updatePassword->get('password')"/>
            </div>
            <div>
                <x-input-label for="update_password_password_confirmation" value="Confirmar contraseña"/>
                <x-profile.password-input id="update_password_password_confirmation" name="password_confirmation"/>
            </div>
        </div>
        <div class="profile-form-actions">
            <button type="submit" class="profile-button"><x-rrhh.icon name="shield" class="h-4 w-4"/>Actualizar contraseña</button>
            @if (session('status') === 'password-updated')
                <p role="status" class="profile-success"><x-rrhh.icon name="check" class="h-4 w-4 shrink-0"/>Tu contraseña se actualizó correctamente.</p>
            @endif
        </div>
    </form>
</section>