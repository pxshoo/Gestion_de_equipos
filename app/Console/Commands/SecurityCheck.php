<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SecurityCheck extends Command
{
    protected $signature = 'security:check {--production : Verifica requisitos de despliegue HTTPS}';

    protected $description = 'Comprueba configuración y credenciales predeterminadas sin revelar secretos ni modificar datos.';

    public function handle(): int
    {
        $failures = [];
        if ($this->option('production') || app()->isProduction()) {
            if (config('app.debug')) $failures[] = 'APP_DEBUG debe estar desactivado.';
            if (! str_starts_with(config('app.url'), 'https://')) $failures[] = 'APP_URL debe usar HTTPS.';
            if (! config('session.secure')) $failures[] = 'Las cookies de sesión deben usar Secure.';
            if (! config('session.http_only')) $failures[] = 'Las cookies de sesión deben usar HttpOnly.';
            if (! in_array(config('session.same_site'), ['lax', 'strict'], true)) $failures[] = 'SameSite debe ser lax o strict.';
            if (! config('app.key')) $failures[] = 'Falta APP_KEY.';
        }
        if (config('filesystems.disks.local.serve')) $failures[] = 'El disco privado no debe habilitar enlaces de acceso directo.';
        $weak = 0;
        foreach (User::whereIn('email', ['admin@admin.com', 'test@example.com'])->get() as $user) {
            foreach (['12345678', 'password'] as $knownPassword) {
                if (Hash::check($knownPassword, $user->password)) {
                    $weak++;
                    break;
                }
            }
        }
        if ($weak) $failures[] = "Hay {$weak} cuenta(s) con credenciales de ejemplo conocidas. Cambia su contraseña o elimina las cuentas de prueba.";
        foreach ($failures as $failure) $this->error($failure);
        if ($failures) return self::FAILURE;
        $this->info('Comprobaciones locales correctas. Ejecuta también composer audit y npm audit; este comando no sustituye una auditoría de infraestructura.');

        return self::SUCCESS;
    }
}
