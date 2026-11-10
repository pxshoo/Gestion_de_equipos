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
        Schema::create('departamentos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('clave')->unique();
            $table->timestamps();
        });

        foreach (['Desarrollo', 'Soporte', 'Administración', 'RRHH', 'Instalaciones Chiloé', 'Inmaculada', 'Proyectos'] as $nombre) {
            DB::table('departamentos')->insert([
                'nombre' => $nombre,
                'clave' => Str::lower(Str::ascii($nombre)),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('equipos', function (Blueprint $table) {
            $table->string('departamento')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('equipos', fn (Blueprint $table) => $table->dropColumn('departamento'));
        Schema::dropIfExists('departamentos');
    }
};
