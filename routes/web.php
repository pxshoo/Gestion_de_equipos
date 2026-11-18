<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\EquipoController; // <-- Esta línea es la que faltaba
use App\Http\Controllers\NotificationEmailController;
use App\Http\Controllers\ReasignacionController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\PlatformController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RRHH\CandidatoController;
use App\Http\Controllers\RRHH\CargoPostulacionController;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? auth()->user()->rutaDeInicio() : 'login');
});

Route::get('/plataformas', PlatformController::class)->middleware('auth')->name('plataformas.index');

Route::get('/dashboard', [EquipoController::class, 'index'])
    ->middleware(['auth', 'verified', 'can_manage_equipment'])
    ->name('dashboard');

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

Route::middleware(['auth', 'can_manage_equipment'])->group(function () {
    Route::get('/equipos/{equipo}/fotos/{foto}', [\App\Http\Controllers\EquipoFotoController::class, 'show'])->name('equipos.fotos.show');
    Route::post('/equipos/{equipo}/fotos', [\App\Http\Controllers\EquipoFotoController::class, 'store'])->name('equipos.fotos.store');
    Route::delete('/equipos/{equipo}/fotos/{foto}', [\App\Http\Controllers\EquipoFotoController::class, 'destroy'])->name('equipos.fotos.destroy');
    Route::get('/reasignaciones', [ReasignacionController::class, 'index'])->name('reasignaciones.index');
    Route::get('/equipos/metrics', [EquipoController::class, 'metrics'])->name('equipos.metrics');
    Route::get('/equipos/export', [EquipoController::class, 'export'])->name('equipos.export');
    Route::post('/equipos', [EquipoController::class, 'store'])->name('equipos.store');
    Route::put('/equipos/{equipo}', [EquipoController::class, 'update'])->name('equipos.update');
    Route::patch('/equipos/{equipo}/reasignar', [EquipoController::class, 'reasignar'])->name('equipos.reasignar');
    Route::delete('/equipos/{equipo}', [EquipoController::class, 'destroy'])->name('equipos.destroy');

});

Route::middleware(['auth', 'super_admin'])->group(function () {
    Route::post('/notificacion-correos', [NotificationEmailController::class, 'store'])->name('notificacion-correos.store');
    Route::delete('/notificacion-correos/{notificationEmail}', [NotificationEmailController::class, 'destroy'])->name('notificacion-correos.destroy');
    Route::get('/usuarios', [UserManagementController::class, 'index'])->name('usuarios.index');
    Route::post('/usuarios', [UserManagementController::class, 'store'])->name('usuarios.store');
    Route::put('/usuarios/{usuario}', [UserManagementController::class, 'update'])->name('usuarios.update');
    Route::delete('/usuarios/{usuario}', [UserManagementController::class, 'destroy'])->name('usuarios.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
