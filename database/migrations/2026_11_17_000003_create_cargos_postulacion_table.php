<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cargos_postulacion', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name', 120);
            $table->string('normalized_name', 180)->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
        foreach ([
            'informatica' => 'Practicante de Informática',
            'electricidad' => 'Practicante de Electricidad',
            'administracion' => 'Practicante de Administración',
            'planificacion_proyectos' => 'Practicante de Planificación y Proyectos',
        ] as $code => $name) {
            DB::table('cargos_postulacion')->insert([
                'code' => $code, 'name' => $name,
                'normalized_name' => Str::lower(Str::ascii($name)),
                'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cargos_postulacion');
    }
};
