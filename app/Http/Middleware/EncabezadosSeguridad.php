<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EncabezadosSeguridad
{
    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);
        $respuesta->headers->set('X-Content-Type-Options', 'nosniff');
        $respuesta->headers->set('X-Frame-Options', 'DENY');
        if (!$respuesta->headers->has('Referrer-Policy')) {
            $respuesta->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
        $respuesta->headers->set('Content-Security-Policy', "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; frame-ancestors 'none'; object-src 'none'; base-uri 'self'; form-action 'self'");
        if ($request->is('api/*', 'presentacion/acceso/*', 'presentacion/aplicacion/*', 'presentacion/administracion/*',
            'presentacion/plataforma/*', 'presentacion/paginas/recuperar-contrasena.html', 'presentacion/paginas/restablecer-contrasena.html')) {
            $respuesta->headers->set('Cache-Control', 'private, no-store');
        }
        return $respuesta;
    }
}
