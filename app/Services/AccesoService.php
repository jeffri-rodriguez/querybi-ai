<?php

namespace App\Services;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AccesoService
{
    // Hash ficticio para que una cuenta inexistente también requiera una comprobación bcrypt.
    private const HASH_FICTICIO = '$2y$12$v7HByAkgoZrUPw4Y6J/6R.c9cL4U/xMHHUAGT5HZ4qDdGCPm2.492';

    public function autenticar(string $correo, #[\SensitiveParameter] string $clave): ?Usuario
    {
        $correo = strtolower(trim($correo));
        if (strlen($correo) > 120 || !filter_var($correo, FILTER_VALIDATE_EMAIL) || $clave === '' || strlen($clave) > 72 || str_contains($clave, "\0")) {
            return null;
        }
        $cuenta = Usuario::query()->where('email', $correo)->first();
        $claveValida = Hash::check($clave, $cuenta?->password ?? self::HASH_FICTICIO);
        return $cuenta && $claveValida && $cuenta->accesoHabilitado() ? $cuenta : null;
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
