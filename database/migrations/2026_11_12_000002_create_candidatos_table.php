<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidatos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            // Los datos extraídos pueden ser null cuando no figuran en el CV.
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->integer('years_of_experience')->nullable();
            // Laravel traduce jsonb a JSON en MySQL y a texto en SQLite.
            $table->jsonb('skills')->nullable();
            $table->string('education_level')->nullable();
            $table->boolean('driver_license')->nullable();
            $table->string('cv_file_path');
            $table->string('status')->default('nuevo')->index();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidatos');
    }
};
