<section id="eliminar-cuenta" class="profile-panel profile-danger" aria-labelledby="profile-delete-title" tabindex="-1"
    x-data="{
        previousOverflow: null,
        init() { if ({{ $errors->userDeletion->isNotEmpty() ? 'true' : 'false' }}) this.$nextTick(() => this.open()); },
        open() {
            if (this.$refs.dialog.open) return;
            this.previousOverflow = document.documentElement.style.overflow;
            this.$refs.dialog.showModal();
            document.documentElement.style.overflow = 'hidden';
            this.$refs.dialog.querySelector('input[name=password]').focus();
        },
        close() { this.$refs.dialog.close(); },
        closed() {
            if (this.previousOverflow !== null) document.documentElement.style.overflow = this.previousOverflow;
            this.previousOverflow = null;
            this.$refs.trigger.focus();
        },
        destroy() { if (this.previousOverflow !== null) document.documentElement.style.overflow = this.previousOverflow; }
    }">
    <div class="profile-danger-description">
        <header class="profile-panel-heading">
            <span class="profile-section-icon" aria-hidden="true"><x-rrhh.icon name="trash"/></span>
            <div><h2 id="profile-delete-title">Eliminar cuenta</h2><p>Esta acción es permanente. Guarda la información que necesites antes de continuar.</p></div>
        </header>
        <button type="button" class="profile-button profile-button-danger-outline" x-ref="trigger" @click="open()" aria-haspopup="dialog" aria-controls="confirm-user-deletion"><x-rrhh.icon name="trash" class="h-4 w-4"/>Eliminar cuenta</button>
    </div>
    <dialog id="confirm-user-deletion" class="profile-delete-dialog" x-ref="dialog" aria-labelledby="profile-delete-dialog-title" aria-describedby="profile-delete-dialog-description" @cancel.prevent="close()" @close="closed()">
        <form method="post" action="{{ route('profile.destroy') }}" class="profile-delete-form">
            @csrf
            @method('delete')
            <span class="profile-section-icon" aria-hidden="true"><x-rrhh.icon name="trash"/></span>
            <h2 id="profile-delete-dialog-title">¿Quieres eliminar tu cuenta?</h2>
            <p id="profile-delete-dialog-description">Introduce tu contraseña para confirmar la eliminación permanente de tu cuenta.</p>
            <div class="mt-6">
                <x-input-label for="password" value="Contraseña actual"/>
                <x-profile.password-input id="password" name="password" autocomplete="current-password" :invalid="$errors->userDeletion->has('password')" error-id="profile-delete-password-error"/>
                <x-input-error id="profile-delete-password-error" class="profile-field-error" :messages="$errors->userDeletion->get('password')"/>
            </div>
            <div class="profile-dialog-actions">
                <button type="button" class="profile-button profile-button-secondary" @click="close()">Cancelar</button>
                <button type="submit" class="profile-button profile-button-danger">Eliminar mi cuenta</button>
            </div>
        </form>
    </dialog>
</section>
