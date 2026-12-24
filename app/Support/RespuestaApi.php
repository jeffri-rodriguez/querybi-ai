<?php

namespace App\Support;

use DomainException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class RespuestaApi
{
    public static function datos(mixed $datos, int $estado = 200, array $cabeceras = []): JsonResponse
    {
        return response()->json(['datos' => $datos], $estado, $cabeceras + ['Cache-Control' => 'private, no-store']);
    }

    public static function error(string $mensaje, int $estado, array $errores = [], array $cabeceras = []): JsonResponse
    {
        $cuerpo = ['mensaje' => $mensaje];
        if ($errores) {
            $cuerpo['errores'] = $errores;
        }
        return response()->json($cuerpo, $estado, $cabeceras + ['Cache-Control' => 'private, no-store']);
    }

    public static function excepcion(Throwable $error): JsonResponse
    {
        if ($error instanceof AuthenticationException) {
            return self::error('Se requiere un token de acceso válido.', 401, cabeceras: ['WWW-Authenticate' => 'Bearer']);
        }
        if ($error instanceof ValidationException) {
            return self::error('Revisa los datos enviados.', 422, $error->errors());
        }
        if ($error instanceof DomainException && in_array($error->getCode(), [400, 401, 403, 404, 409, 422, 503], true)) {
            return self::error($error->getMessage(), $error->getCode());
        }
        if ($error instanceof HttpExceptionInterface) {
            $estado = $error->getStatusCode();
            $mensaje = match ($estado) {
                400 => 'La solicitud contiene JSON no válido.',
                401 => 'Se requiere un token de acceso válido.',
                403 => 'Tu cuenta no tiene permiso para esta operación.',
                404 => 'El recurso solicitado no está disponible.',
                405 => 'Método HTTP no permitido para este recurso.',
                413 => 'El cuerpo de la solicitud supera el tamaño permitido.',
                415 => 'Utiliza Content-Type: application/json.',
                429 => 'Demasiadas solicitudes. Intenta más tarde.',
                default => 'No se pudo completar la solicitud.',
            };
            return self::error($mensaje, $estado, cabeceras: $error->getHeaders());
        }
        return self::error('No se pudo completar la solicitud. Intenta nuevamente.', 503);
    }
}
