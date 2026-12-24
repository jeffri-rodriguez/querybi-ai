<?php

namespace App\Services;

use App\Models\Usuario;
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
}
