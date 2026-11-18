<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidatos', function (Blueprint $table) {
            $table->unsignedTinyInteger('cv_processing_progress')->default(0);
            $table->string('cv_processing_stage', 30)->nullable();
            $table->unsignedTinyInteger('cv_processing_attempt')->default(0);
            $table->string('cv_processing_error_code', 80)->nullable();
            $table->string('cv_processing_error_hint')->nullable();
        });
        DB::table('candidatos')->where('cv_processing_status', 'completed')->update(['cv_processing_progress' => 100, 'cv_processing_stage' => 'completed']);
        DB::table('candidatos')->where('cv_processing_status', 'pending')->update(['cv_processing_progress' => 5, 'cv_processing_stage' => 'queued']);
    }

    public function down(): void
    {
        Schema::table('candidatos', fn (Blueprint $table) => $table->dropColumn(['cv_processing_progress', 'cv_processing_stage', 'cv_processing_attempt', 'cv_processing_error_code', 'cv_processing_error_hint']));
    }
};
