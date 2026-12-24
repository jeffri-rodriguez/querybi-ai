<?php

use App\Http\Controllers\AccesoController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\ConsultasController;
use App\Http\Controllers\EsquemaController;
use App\Http\Controllers\EvaluacionIaController;
use App\Http\Controllers\FuentesController;
use App\Http\Controllers\GestionController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\PublicoController;
use App\Http\Controllers\RecuperacionController;
use App\Http\Controllers\ReportesController;
use Illuminate\Support\Facades\Route;

Route::get('/', static fn () => redirect()->route('publico.inicio', status: 302));

Route::prefix('presentacion')->group(function () {
    Route::get('index.html', [PublicoController::class, 'inicio'])->name('publico.inicio');
    Route::match(['get', 'post'], 'paginas/recuperar-contrasena.html', [RecuperacionController::class, 'solicitar'])
        ->middleware('throttle:recuperar')->name('acceso.recuperar');
    Route::match(['get', 'post'], 'paginas/restablecer-contrasena.html', [RecuperacionController::class, 'restablecer'])
        ->middleware('throttle:restablecer')->name('acceso.restablecer');
    Route::get('paginas/{pagina}.html', [PublicoController::class, 'pagina'])
        ->whereIn('pagina', ['producto', 'como-funciona', 'nosotros', 'ayuda'])->name('publico.pagina');

    Route::match(['get', 'post'], 'acceso/login.php', [AccesoController::class, 'login'])->middleware('throttle:acceso-login')->name('login');
    Route::post('acceso/salir.php', [AccesoController::class, 'salir'])->name('logout');
    Route::match(['get', 'post'], 'aplicacion/perfil.php', [PerfilController::class, 'index'])->middleware(['rol:superadministrador,administrador,usuario', 'throttle:cuenta'])->name('aplicacion.perfil');

    Route::prefix('aplicacion')->name('aplicacion.')->middleware('rol:administrador,usuario')->group(function () {
        Route::get('panel.php', [PanelController::class, 'empresarial'])->name('panel');
        Route::match(['get', 'post'], 'consultas.php', [ConsultasController::class, 'index'])->middleware('throttle:consultas-web')->name('consultas');
        Route::match(['get', 'post'], 'ejemplos.php', [ConsultasController::class, 'ejemplos'])->middleware('throttle:lecturas-web')->name('ejemplos');
        Route::get('historial.php', [ConsultasController::class, 'historial'])->name('historial');
        Route::get('detalle-consulta.php', [ConsultasController::class, 'detalle'])->name('detalle');
        Route::post('validar-consulta.php', [ConsultasController::class, 'validar'])->middleware('throttle:lecturas-web')->name('validar');
        Route::post('ejecutar-consulta.php', [ConsultasController::class, 'ejecutar'])->middleware('throttle:lecturas-web')->name('ejecutar');
        Route::match(['get', 'post'], 'reportes.php', [ReportesController::class, 'index'])->name('reportes');
    });

    Route::prefix('administracion')->name('administracion.')->middleware('rol:administrador')->group(function () {
        Route::match(['get', 'post'], 'evaluacion-ia.php', [EvaluacionIaController::class, 'index'])->middleware('throttle:consultas-web')->name('evaluacion');
        Route::get('fuentes.php', [FuentesController::class, 'lista'])->name('fuentes');
        Route::get('detalle-fuente.php', [FuentesController::class, 'detalle'])->name('fuentes.detalle');
        Route::match(['get', 'post'], 'configurar-fuente.php', [FuentesController::class, 'formulario'])->name('fuentes.formulario');
        Route::post('probar-fuente.php', [FuentesController::class, 'probar'])->middleware('throttle:lecturas-web')->name('fuentes.probar');
        Route::match(['get', 'post'], 'esquema.php', [EsquemaController::class, 'index'])->name('esquema');
        Route::match(['get', 'post'], 'catalogo-esquema.php', [CatalogoController::class, 'index'])->name('catalogo');
        Route::match(['get', 'post'], 'usuarios.php', [GestionController::class, 'usuarios'])->name('usuarios');
    });

    Route::prefix('plataforma')->name('plataforma.')->middleware('rol:superadministrador')->group(function () {
        Route::get('panel.php', [PanelController::class, 'plataforma'])->name('panel');
        Route::match(['get', 'post'], 'empresas.php', [GestionController::class, 'empresas'])->name('empresas');
        Route::match(['get', 'post'], 'administradores.php', [GestionController::class, 'administradores'])->name('administradores');
    });
});
