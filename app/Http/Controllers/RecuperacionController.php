<?php

namespace App\Http\Controllers;

use App\Services\RecuperacionService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RecuperacionController extends Controller
{
    public function __construct(private RecuperacionService $recuperacion) {}

    public function solicitar(Request $request): Response
    {
        $correo = '';
        $error = '';
        $estado = 200;
        $disponible = $this->recuperacion->disponible();
        try {
            if ($request->isMethod('post')) {
                $correo = strtolower($this->texto($request->input('correo')));
                if (strlen($correo) > 120 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                    throw new DomainException('Escribe un correo válido.', 422);
                }
                $this->recuperacion->solicitar($correo);
                return $this->privada(redirect()->route('acceso.recuperar', status: 303)->with('recuperacion_mensaje',
                    'Si la cuenta está registrada y habilitada, recibirás un enlace para restablecer tu contraseña.'));
            }
        } catch (DomainException $fallo) {
            $error = $fallo->getMessage();
            $estado = $fallo->getCode() ?: 422;
        } catch (Throwable $fallo) {
            return $this->privada($this->fallo($fallo, 'No se pudo procesar la solicitud de recuperación.', 'presentacion/paginas/recuperar-contrasena.html'));
        }
        return $this->privada(response()->view('publico.recuperar-contrasena', compact('correo', 'error', 'disponible'), $estado));
    }

    public function restablecer(Request $request): Response
    {
        try {
            if ($request->isMethod('get') && $request->query->has('token')) {
                $huella = $this->recuperacion->verificarEnlace($this->texto($request->query('token')));
                $request->session()->forget('recuperacion_huella');
                if ($huella !== null) {
                    $request->session()->regenerate();
                    $request->session()->put('recuperacion_huella', $huella);
                }
                return $this->privada(redirect()->route('acceso.restablecer', status: 303));
            }
            $huella = (string) $request->session()->get('recuperacion_huella', '');
            $vigente = $this->recuperacion->vigente($huella);
            $error = '';
            $estado = 200;
            if ($request->isMethod('post')) {
                try {
                    $nueva = $request->input('clave_nueva');
                    $confirmacion = $request->input('clave_confirmacion');
                    $this->recuperacion->restablecer($huella, is_string($nueva) ? $nueva : '', is_string($confirmacion) ? $confirmacion : '');
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                    return $this->privada(redirect()->route('login', status: 303)->with('acceso_mensaje', 'Tu contraseña se restableció. Ingresa con tu nueva contraseña.'));
                } catch (DomainException $fallo) {
                    $error = $fallo->getMessage();
                    $estado = 422;
                    $vigente = $this->recuperacion->vigente($huella);
                }
            }
            if (!$vigente) $request->session()->forget('recuperacion_huella');
            return $this->privada(response()->view('publico.restablecer-contrasena', compact('vigente', 'error'), $estado));
        } catch (Throwable $fallo) {
            return $this->privada($this->fallo($fallo, 'No se pudo procesar el enlace de recuperación.', 'presentacion/paginas/recuperar-contrasena.html'));
        }
    }

    private function privada(Response $respuesta): Response
    {
        $respuesta->headers->set('Cache-Control', 'no-store, private');
        $respuesta->headers->set('Referrer-Policy', 'no-referrer');
        return $respuesta;
    }
}
