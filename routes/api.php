<?php

use App\Http\Controllers\Api\AccesoApiController;
use App\Http\Controllers\Api\ConsultasApiController;
use App\Http\Controllers\Api\FuentesApiController;
use App\Http\Controllers\Api\PanelApiController;
use App\Http\Controllers\Api\ReportesApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('auth/login', [AccesoApiController::class, 'login'])->middleware('throttle:acceso-login')->name('login');

    Route::middleware(['auth:api', 'throttle:api'])->group(function () {
        Route::get('auth/perfil', [AccesoApiController::class, 'perfil'])->name('perfil');
        Route::post('auth/logout', [AccesoApiController::class, 'salir'])->name('logout');

        Route::middleware('rol.api:administrador,usuario')->group(function () {
            Route::get('panel', [PanelApiController::class, 'empresarial'])->name('panel');
            Route::get('fuentes', [FuentesApiController::class, 'index'])->name('fuentes');
            Route::get('consultas', [ConsultasApiController::class, 'index'])->name('consultas');
            Route::post('consultas', [ConsultasApiController::class, 'guardar'])->middleware('throttle:api-consultas')->name('consultas.guardar');
            Route::get('consultas/{consulta}', [ConsultasApiController::class, 'mostrar'])->whereNumber('consulta')->name('consultas.detalle');
            Route::get('consultas/{consulta}/resultado', [ConsultasApiController::class, 'resultado'])->whereNumber('consulta')->name('consultas.resultado');
            Route::post('consultas/{consulta}/validar', [ConsultasApiController::class, 'validar'])->whereNumber('consulta')->middleware('throttle:api-consultas')->name('consultas.validar');
            Route::post('consultas/{consulta}/ejecutar', [ConsultasApiController::class, 'ejecutar'])->whereNumber('consulta')->middleware('throttle:api-consultas')->name('consultas.ejecutar');
            Route::get('reportes', [ReportesApiController::class, 'index'])->name('reportes');
            Route::post('reportes', [ReportesApiController::class, 'guardar'])->name('reportes.guardar');
            Route::get('reportes/{reporte}', [ReportesApiController::class, 'mostrar'])->whereNumber('reporte')->name('reportes.detalle');
            Route::patch('reportes/{reporte}', [ReportesApiController::class, 'editar'])->whereNumber('reporte')->name('reportes.editar');
            Route::delete('reportes/{reporte}', [ReportesApiController::class, 'eliminar'])->whereNumber('reporte')->name('reportes.eliminar');
        });

        Route::get('fuentes/{fuente}/esquema', [FuentesApiController::class, 'esquema'])->whereNumber('fuente')->middleware('rol.api:administrador')->name('fuentes.esquema');
        Route::get('plataforma/indicadores', [PanelApiController::class, 'plataforma'])->middleware('rol.api:superadministrador')->name('plataforma.indicadores');
    });
});
