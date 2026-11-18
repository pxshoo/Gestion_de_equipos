<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Accounts must be provisioned explicitly; never seed a known password.
        $this->command?->warn('No se crean usuarios con credenciales predeterminadas. Usa php artisan security:create-admin correo@dominio.cl.');
    }
}
