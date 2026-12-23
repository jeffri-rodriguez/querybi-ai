<?php

use App\Http\Controllers\PublicoController;
use Illuminate\Support\Facades\Route;

Route::get('/', static fn() => redirect()->route('publico.inicio', status: 302));
Route::get('/presentacion/index.html', [PublicoController::class, 'inicio'])->name('publico.inicio');
Route::get('/presentacion/paginas/{pagina}.html', [PublicoController::class, 'pagina'])
    ->whereIn('pagina', ['producto', 'como-funciona', 'nosotros', 'ayuda', 'recuperar-contrasena'])
    ->name('publico.pagina');
