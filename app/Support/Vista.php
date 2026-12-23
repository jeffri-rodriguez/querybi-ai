<?php

namespace App\Support;

use App\Models\Usuario;
use Illuminate\Support\Facades\Auth;

class Vista
{
    public static function cuenta(): array
    {
        /** @var Usuario $usuario */
        $usuario = Auth::user();
        return [
            'id' => (string) $usuario->id,
            'nombre' => $usuario->nombre,
            'correo' => $usuario->email,
            'rol' => $usuario->rol,
            'empresa_id' => $usuario->empresa_id === null ? null : (string) $usuario->empresa_id,
            'empresa_nombre' => $usuario->rol === 'superadministrador' ? 'Plataforma QueryBI' : $usuario->empresa->nombre_empresa,
        ];
    }

    public static function nombreRol(string $rol): string
    {
        return ['superadministrador' => 'Superadministrador', 'administrador' => 'Administrador', 'usuario' => 'Usuario'][$rol] ?? 'Sin rol';
    }

    public static function inicio(): string
    {
        return Auth::user()?->rol === 'superadministrador'
            ? 'presentacion/plataforma/panel.php' : 'presentacion/aplicacion/panel.php';
    }
}
