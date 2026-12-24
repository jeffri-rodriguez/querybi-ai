<?php

use App\Support\RespuestaApi;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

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
            if ($request->is('api/*')) return RespuestaApi::excepcion($error);
            if ($request->expectsJson() || !$error instanceof HttpExceptionInterface) return null;
            $estado = $error->getStatusCode();
            $pantallas = [
                403 => ['Acceso restringido', 'Tu cuenta no tiene permiso para abrir esta sección.', 'presentacion/acceso/login.php', 'Ir al panel'],
                404 => ['Página no encontrada', 'La página solicitada no está disponible. Utiliza los enlaces del sitio para continuar.', 'presentacion/index.html', 'Volver al inicio'],
                405 => ['Acción no permitida', 'Abre la opción correspondiente desde la aplicación y vuelve a intentarlo.', 'presentacion/acceso/login.php', 'Ir al panel'],
                419 => ['La sesión del formulario caducó', 'Vuelve a abrir el formulario e inténtalo de nuevo.', 'presentacion/acceso/login.php', 'Volver al acceso'],
                429 => ['Demasiadas solicitudes', 'Has alcanzado temporalmente el límite de solicitudes. Espera unos instantes antes de intentarlo nuevamente.', 'presentacion/acceso/login.php', 'Volver al acceso'],
                503 => ['Servicio temporalmente no disponible', 'No se pudo completar la solicitud. Inténtalo nuevamente en unos minutos.', 'presentacion/index.html', 'Volver al inicio'],
            ];
            if (!isset($pantallas[$estado])) return null;
            [$titulo, $mensaje, $destino, $textoRegreso] = $pantallas[$estado];
            return response()->view('compartido.error', compact('titulo', 'mensaje', 'destino', 'textoRegreso'), $estado, $error->getHeaders());
        });
    })->create();
