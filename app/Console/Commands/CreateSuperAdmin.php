<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateSuperAdmin extends Command
{
    protected $signature = 'security:create-admin {email} {--name=Administrador} {--reset : Solo cambia la contraseña de una cuenta existente, conservando sus permisos}';

    protected $description = 'Crea un superadministrador con contraseña oculta, sin credenciales predeterminadas.';

    public function handle(): int
    {
        $reset = (bool) $this->option('reset');
        $data = ['email' => $this->argument('email'), 'name' => $this->option('name')];
        $validator = Validator::make($data, [
            'email' => ['required', 'string', 'email', 'max:255', $reset ? 'exists:users,email' : 'unique:users,email'],
            'name' => ['required', 'string', 'max:255'],
        ]);
        if ($validator->fails()) {
            $this->error('El correo debe ser válido, no estar registrado y el nombre debe tener hasta 255 caracteres.');
            return self::FAILURE;
        }
        // No password argument/option: avoid exposing it in shell history or process lists.
        $password = $this->secret('Contraseña (al menos 12 caracteres)');
        $confirmation = $this->secret('Confirmar contraseña');
        if (! is_string($password) || mb_strlen($password) < 12 || strlen($password) > 72
            || $password !== $confirmation || preg_match('/^(?:password|123456|qwerty|admin)/i', $password)) {
            $this->error('Usa una contraseña distinta, entre 12 caracteres y 72 bytes, y confírmala correctamente.');
            return self::FAILURE;
        }
        if ($reset) {
            $user = User::where('email', $data['email'])->firstOrFail();
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            app(\App\Services\RevokeUserSessions::class)->revoke($user);
            $this->info('Contraseña cambiada. Los permisos se conservan y las sesiones anteriores deben autenticarse de nuevo.');
        } else {
            User::create($data + ['password' => $password, 'is_super_admin' => true,
                'can_manage_hr' => true, 'can_manage_equipment' => true,
                'can_crear' => true, 'can_editar' => true, 'can_eliminar' => true]);
            $this->info('Superadministrador creado. La contraseña no se envía por correo.');
        }

        return self::SUCCESS;
    }
}
