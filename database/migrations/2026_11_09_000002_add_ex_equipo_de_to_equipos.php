<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipos', function (Blueprint $table) {
            $table->string('ex_equipo_de')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('equipos', fn (Blueprint $table) => $table->dropColumn('ex_equipo_de'));
    }
};
