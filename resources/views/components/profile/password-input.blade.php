@props(['id', 'name', 'autocomplete' => 'new-password', 'invalid' => false, 'errorId' => null])
<div class="profile-password-field" x-data="{ visible: false }">
    <x-text-input :id="$id" :name="$name" type="password" x-bind:type="visible ? 'text' : 'password'" :autocomplete="$autocomplete" required
        :aria-invalid="$invalid ? 'true' : 'false'" :aria-describedby="$invalid ? $errorId : null" {{ $attributes->class(['profile-input']) }}/>
    <button type="button" class="profile-password-toggle" @click="visible = !visible" :aria-pressed="visible ? 'true' : 'false'" :aria-label="visible ? 'Ocultar contraseña' : 'Mostrar contraseña'" aria-label="Mostrar contraseña" aria-pressed="false" aria-controls="{{ $id }}">
        <x-rrhh.icon name="eye" class="h-4 w-4" x-show="!visible"/>
        <x-rrhh.icon name="eye-off" class="h-4 w-4" x-show="visible" x-cloak/>
    </button>
</div>
