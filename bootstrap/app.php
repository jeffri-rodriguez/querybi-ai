<?php

use App\Support\RespuestaApi;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(\App\Http\Middleware\EncabezadosSeguridad::class);
        $middleware->alias([
            'rol' => \App\Http\Middleware\VerificarRol::class,
            'rol.api' => \App\Http\Middleware\VerificarRolApi::class,
        ]);
        $middleware->api(prepend: [\App\Http\Middleware\JsonApi::class]);
        $middleware->trimStrings(except: ['clave', 'password', 'clave_conexion', 'clave_actual', 'clave_nueva', 'clave_confirmacion']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['clave', 'clave_conexion', 'token', 'clave_actual', 'clave_nueva', 'clave_confirmacion']);
        $exceptions->shouldRenderJsonWhen(fn (Request $request, Throwable $error) => $request->is('api/*') || $request->expectsJson());
        $exceptions->render(function (Throwable $error, Request $request) {
            return $request->is('api/*') ? RespuestaApi::excepcion($error) : null;
        });
    })->create();
