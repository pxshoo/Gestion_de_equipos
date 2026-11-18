<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Equipos\NotificationEmailController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\PlatformController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? auth()->user()->rutaDeInicio() : 'login');
});

Route::get('/plataformas', PlatformController::class)->middleware('auth')->name('plataformas.index');

require __DIR__.'/modules/equipos.php';
require __DIR__.'/modules/rrhh.php';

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
