<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use JsonException;
use Symfony\Component\HttpFoundation\Response;

class JsonApi
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');
        if (in_array($request->method(), ['POST', 'PUT', 'PATCH'], true) && $request->getContent() !== '') {
            abort_unless($request->isJson(), 415);
            abort_if(strlen($request->getContent()) > 131072, 413);
            try {
                $entrada = json_decode($request->getContent(), false, 32, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                abort(400);
            }
            abort_unless(is_object($entrada), 400);
        }
        $respuesta = $next($request);
        $respuesta->headers->set('Cache-Control', 'private, no-store');
        return $respuesta;
    }
}
