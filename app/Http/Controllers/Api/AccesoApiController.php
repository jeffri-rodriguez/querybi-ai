<?php

namespace App\Http\Controllers\Api;

use App\Models\Usuario;
use App\Services\AccesoService;
use App\Services\TokenApiService;
use App\Support\RespuestaApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AccesoApiController
{
    public function __construct(private AccesoService $acceso, private TokenApiService $tokens) {}

    public function login(Request $request)
    {
        $datos = Validator::make($request->json()->all(), [
            'correo' => ['required', 'string', 'email', 'max:120'],
            'clave' => ['required', 'string', 'max:4096'],
        ], [
            'correo.*' => 'Escribe un correo válido.',
            'clave.*' => 'Escribe una contraseña válida.',
        ])->validate();
        $usuario = $this->acceso->autenticar($datos['correo'], $datos['clave']);
        if (!$usuario) {
            return RespuestaApi::error('No se pudo iniciar sesión. Revisa tus credenciales y que tu cuenta esté habilitada.', 401);
        }
        return RespuestaApi::datos($this->tokens->emitir($usuario) + ['usuario' => $this->cuenta($usuario)]);
    }

    public function perfil(Request $request)
    {
        return RespuestaApi::datos($this->cuenta($request->user()));
    }

    public function salir(Request $request)
    {
        $this->tokens->revocar($request);
        return response()->noContent();
    }

    private function cuenta(Usuario $usuario): array
    {
        return ['id' => $usuario->id, 'nombre' => $usuario->nombre, 'correo' => $usuario->email,
            'rol' => $usuario->rol, 'empresa_id' => $usuario->empresa_id];
    }
}
