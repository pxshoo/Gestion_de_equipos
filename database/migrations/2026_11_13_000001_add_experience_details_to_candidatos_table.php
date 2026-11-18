<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidatos', function (Blueprint $table) {
            $table->unsignedInteger('experience_months')->nullable();
            $table->string('experience_source', 30)->nullable();
            $table->jsonb('work_experience')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('candidatos', fn (Blueprint $table) => $table->dropColumn(['experience_months', 'experience_source', 'work_experience']));
    }
};
