<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RRHH\CandidatoController;
use App\Http\Controllers\RRHH\CargoPostulacionController;

Route::get('/postular', [CandidatoController::class, 'postular'])->name('rrhh.postular');
Route::post('/postular', [CandidatoController::class, 'upload'])->middleware('throttle:public-cv')->name('rrhh.upload');

Route::middleware(['auth', 'can_manage_hr'])->prefix('rrhh')->name('rrhh.')->group(function () {
    Route::get('/', [CandidatoController::class, 'index'])->name('index');
    Route::post('/cargos', [CargoPostulacionController::class, 'store'])->name('cargos.store');
    Route::patch('/cargos/{cargo}/estado', [CargoPostulacionController::class, 'updateStatus'])->name('cargos.status');
    Route::get('/candidatos/export', [CandidatoController::class, 'export'])->name('export');
    Route::get('/candidatos/progreso', [CandidatoController::class, 'progress'])->name('progress');
    Route::post('/candidatos/{candidato}/procesar', [CandidatoController::class, 'retryProcessing'])->middleware('throttle:cv-retry')->name('candidatos.procesar');
    Route::get('/candidatos/{candidato}/detalles', [CandidatoController::class, 'details'])->name('candidatos.details');
    Route::get('/candidatos/{candidato}/cv', [CandidatoController::class, 'show'])->name('candidatos.show');
    Route::patch('/candidatos/{candidato}/status', [CandidatoController::class, 'updateStatus'])->name('candidatos.update');
    Route::delete('/candidatos/{candidato}', [CandidatoController::class, 'destroy'])->name('candidatos.destroy');
});

