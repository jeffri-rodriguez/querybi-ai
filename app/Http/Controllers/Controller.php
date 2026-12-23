<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

abstract class Controller
{
    protected function texto(mixed $valor): string
    {
        return is_string($valor) ? trim($valor) : '';
    }

    protected function error(int $codigo, string $titulo, string $mensaje, string $destino): Response
    {
        return response()->view('compartido.error', compact('titulo', 'mensaje', 'destino'), $codigo);
    }

    protected function fallo(Throwable $error, string $mensaje, string $destino): Response
    {
        Log::error('Fallo al procesar una solicitud de QueryBI.', ['tipo' => get_class($error), 'codigo' => $error->getCode()]);
        return $this->error(503, 'Servicio no disponible', $mensaje, $destino);
    }
}
