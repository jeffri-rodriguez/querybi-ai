<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\TokenApi;
use App\Models\Usuario;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TokenApiService
{
    private const HORAS_VIGENCIA = 24;

    public function emitir(Usuario $usuario): array
    {
        $token = bin2hex(random_bytes(32));
        $ahora = now();
        $expiracion = $ahora->copy()->addHours(self::HORAS_VIGENCIA);
        DB::transaction(function () use ($usuario, $token, $ahora, $expiracion) {
            if ($usuario->empresa_id !== null) {
                $empresa = Empresa::query()->whereKey($usuario->empresa_id)->lockForUpdate()->first();
                if (!$empresa || $empresa->estado !== 'Activo') {
                    throw new DomainException('La cuenta ya no está habilitada.', 401);
                }
            }
            $cuenta = Usuario::query()->whereKey($usuario->id)->lockForUpdate()->first();
            if (!$cuenta || $cuenta->empresa_id !== $usuario->empresa_id || !$cuenta->accesoHabilitado()
                || !hash_equals($cuenta->huellaSesion(), $usuario->huellaSesion())) {
                throw new DomainException('La cuenta ya no está habilitada.', 401);
            }
            TokenApi::query()->where('usuario_id', $usuario->id)->where('expira_en', '<=', $ahora)->delete();
            TokenApi::create(['usuario_id' => $usuario->id, 'huella' => hash('sha256', $token),
                'creado_en' => $ahora, 'expira_en' => $expiracion]);
        });
        return ['token' => $token, 'tipo' => 'Bearer', 'expira_en' => $expiracion->toIso8601String()];
    }

    public function autenticar(Request $request): ?Usuario
    {
        $cabecera = $request->headers->get('Authorization', '');
        if (!preg_match('/\ABearer ([a-f0-9]{64})\z/i', $cabecera, $coincidencia)) {
            return null;
        }
        $token = TokenApi::query()->where('huella', hash('sha256', $coincidencia[1]))
            ->where('expira_en', '>', now())->with('usuario.empresa')->first();
        if (!$token || !$token->usuario?->accesoHabilitado()) {
            return null;
        }
        $request->attributes->set('token_api_id', $token->id);
        return $token->usuario;
    }

    public function revocar(Request $request): void
    {
        TokenApi::query()->where('usuario_id', $request->user()->id)->whereKey($request->attributes->get('token_api_id'))->delete();
    }
}
