<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'aplicacion' => config('app.name'),
        'estado' => 'disponible',
    ]);
});
