<?php

namespace App\Http\Controllers\Api;

use App\Services\ConsultasService;
use App\Services\GestionService;
use App\Support\RespuestaApi;
use Illuminate\Http\Request;

class PanelApiController
{
    public function __construct(private ConsultasService $consultas, private GestionService $gestion) {}

    public function empresarial(Request $request)
    {
        [$indicadores, $recientes] = $this->consultas->panel($request->user());
        return RespuestaApi::datos(['indicadores' => $indicadores, 'consultas_recientes' => $recientes]);
    }

    public function plataforma()
    {
        return RespuestaApi::datos($this->gestion->indicadores());
    }
}
