<?php

namespace App\Http\Middleware;

use App\Services\AccesoService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class VerificarRol
{
    public function __construct(private AccesoService $acceso) {}

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        try {
            $usuario = $request->user();
            $habilitado = $usuario?->accesoHabilitado() && $this->acceso->sesionVigente($request, $usuario);
        } catch (Throwable $error) {
            Log::error('No se pudo verificar la cuenta.', ['tipo' => get_class($error), 'codigo' => $error->getCode()]);
            return response()->view('compartido.error', [
                'titulo' => 'Servicio no disponible',
                'mensaje' => 'No se pudo verificar tu cuenta. Intenta nuevamente en unos momentos.',
                'destino' => 'presentacion/index.html',
            ], 503);
        }
        if (!$habilitado) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login', status: 303);
        }
        abort_unless(in_array($usuario->rol, $roles, true), 403, 'Tu cuenta no tiene permiso para abrir esta sección.');
        $respuesta = $next($request);
        $respuesta->headers->set('Cache-Control', 'private, no-store');
        return $respuesta;
    }
}
