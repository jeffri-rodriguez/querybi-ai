<?php

namespace App\Http\Controllers;

use App\Services\AccesoService;
use App\Services\CuentaService;
use App\Support\Vista;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Throwable;

class PerfilController extends Controller
{
    public function __construct(private CuentaService $cuentas, private AccesoService $acceso) {}

    public function index(Request $request)
    {
        $cuenta = Vista::cuenta();
        $nombre = $cuenta['nombre'];
        $correo = $cuenta['correo'];
        $accion = '';
        $error = '';
        $estado = 200;
        try {
            if ($request->isMethod('post')) {
                $accion = $this->texto($request->input('accion'));
                if ($accion === 'perfil') {
                    $nombre = $this->texto($request->input('nombre'));
                    $correo = strtolower($this->texto($request->input('correo')));
                    $actualizada = $this->cuentas->actualizarPerfil($request->user(), $nombre, $correo,
                        $this->clave($request, 'clave_actual'));
                    $mensaje = 'Datos de tu cuenta actualizados.';
                } elseif ($accion === 'clave') {
                    $actualizada = $this->cuentas->cambiarClave($request->user(), $this->clave($request, 'clave_actual'),
                        $this->clave($request, 'clave_nueva'), $this->clave($request, 'clave_confirmacion'));
                    $mensaje = 'Contraseña actualizada. Las demás sesiones y tokens de API se cerraron.';
                } else {
                    throw new DomainException('La acción solicitada no es válida.', 422);
                }
                $this->acceso->iniciarSesion($request, $actualizada);
                return redirect()->route('aplicacion.perfil', status: 303)->with('perfil_mensaje', $mensaje);
            }
        } catch (DomainException $fallo) {
            $error = $fallo->getMessage();
            $estado = $fallo->getCode() ?: 422;
        } catch (QueryException $fallo) {
            if (($fallo->errorInfo[1] ?? null) !== 1062 || $accion !== 'perfil') {
                return $this->fallo($fallo, 'No se pudieron guardar los datos de la cuenta.', 'presentacion/aplicacion/perfil.php');
            }
            $error = 'El correo ya está asociado a otra cuenta.';
            $estado = 422;
        } catch (Throwable $fallo) {
            return $this->fallo($fallo, 'No se pudieron guardar los datos de la cuenta.', 'presentacion/aplicacion/perfil.php');
        }
        return response()->view('aplicacion.perfil', compact('cuenta', 'nombre', 'correo', 'accion', 'error'), $estado);
    }

    private function clave(Request $request, string $campo): string
    {
        $valor = $request->input($campo);
        return is_string($valor) ? $valor : '';
    }
}
