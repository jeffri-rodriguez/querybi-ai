<?php

namespace App\Services;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AccesoService
{
    public function autenticar(string $correo, #[\SensitiveParameter] string $clave): ?Usuario
    {
        $correo = strtolower(trim($correo));
        if (strlen($correo) > 120 || !filter_var($correo, FILTER_VALIDATE_EMAIL) || $clave === '' || strlen($clave) > 4096) {
            return null;
        }
        $cuenta = Usuario::query()->where('email', $correo)->first();
        return $cuenta && $cuenta->accesoHabilitado() && Hash::check($clave, $cuenta->password) ? $cuenta : null;
    }

    public function iniciarSesion(Request $request, Usuario $usuario): void
    {
        Auth::login($usuario);
        $request->session()->regenerate();
        $request->session()->put('huella_sesion', $usuario->huellaSesion());
    }

    public function sesionVigente(Request $request, Usuario $usuario): bool
    {
        $huella = $request->session()->get('huella_sesion');
        return is_string($huella) && hash_equals($usuario->huellaSesion(), $huella);
    }
}
