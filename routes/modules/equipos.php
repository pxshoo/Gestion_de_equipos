<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Equipos\EquipoController;
use App\Http\Controllers\Equipos\EquipoFotoController;
use App\Http\Controllers\Equipos\ReasignacionController;

Route::get('/dashboard', [EquipoController::class, 'index'])
    ->middleware(['auth', 'verified', 'can_manage_equipment'])
    ->name('dashboard');

Route::middleware(['auth', 'can_manage_equipment'])->group(function () {
    Route::get('/equipos/{equipo}/fotos/{foto}', [EquipoFotoController::class, 'show'])->name('equipos.fotos.show');
    Route::post('/equipos/{equipo}/fotos', [EquipoFotoController::class, 'store'])->name('equipos.fotos.store');
    Route::delete('/equipos/{equipo}/fotos/{foto}', [EquipoFotoController::class, 'destroy'])->name('equipos.fotos.destroy');
    Route::get('/reasignaciones', [ReasignacionController::class, 'index'])->name('reasignaciones.index');
    Route::get('/equipos/metrics', [EquipoController::class, 'metrics'])->name('equipos.metrics');
    Route::get('/equipos/export', [EquipoController::class, 'export'])->name('equipos.export');
    Route::post('/equipos', [EquipoController::class, 'store'])->name('equipos.store');
    Route::put('/equipos/{equipo}', [EquipoController::class, 'update'])->name('equipos.update');
    Route::patch('/equipos/{equipo}/reasignar', [EquipoController::class, 'reasignar'])->name('equipos.reasignar');
    Route::delete('/equipos/{equipo}', [EquipoController::class, 'destroy'])->name('equipos.destroy');

});

