<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Support\Vista;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Throwable;

class AccesoController extends Controller
{
    public function login(Request $request)
    {
        $correo = '';
        $error = '';
        try {
            if ($request->user()) {
                if ($request->user()->accesoHabilitado()) {
                    return redirect()->to(Vista::inicio(), 303);
                }
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
            if ($request->isMethod('post')) {
                $correo = strtolower($this->texto($request->input('correo')));
                $clave = is_string($request->input('clave')) ? $request->input('clave') : '';
                $cuenta = strlen($correo) <= 120 && filter_var($correo, FILTER_VALIDATE_EMAIL) && $clave !== '' && strlen($clave) <= 4096
                    ? Usuario::query()->where('email', $correo)->first() : null;
                if ($cuenta && $cuenta->accesoHabilitado() && Hash::check($clave, $cuenta->password)) {
                    Auth::login($cuenta);
                    $request->session()->regenerate();
                    return redirect()->to(Vista::inicio(), 303);
                }
                $error = 'No se pudo iniciar sesión. Revisa tus credenciales y que tu cuenta esté habilitada.';
            }
        } catch (Throwable $fallo) {
            return $this->fallo($fallo, 'No se pudo conectar con el servicio de acceso. Inténtalo nuevamente en unos minutos.', 'presentacion/index.html');
        }
        return view('acceso.login', compact('correo', 'error'));
    }

    public function salir(Request $request)
    {
        try {
            Auth::logout();
        } catch (Throwable $error) {
            Log::warning('No se pudo consultar la cuenta al cerrar sesión.', ['codigo' => $error->getCode()]);
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login', status: 303);
    }
}
