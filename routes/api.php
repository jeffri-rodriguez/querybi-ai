<?php

use App\Http\Controllers\Api\AccesoApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('auth/login', [AccesoApiController::class, 'login'])->middleware('throttle:api-login')->name('login');

    Route::middleware(['auth:api', 'throttle:api'])->group(function () {
        Route::get('auth/perfil', [AccesoApiController::class, 'perfil'])->name('perfil');
        Route::post('auth/logout', [AccesoApiController::class, 'salir'])->name('logout');
    });
});
