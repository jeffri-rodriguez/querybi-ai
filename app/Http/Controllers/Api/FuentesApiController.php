<?php

namespace App\Http\Controllers\Api;

use App\Services\ConsultasService;
use App\Services\EsquemaService;
use App\Services\FuentesService;
use App\Support\RespuestaApi;
use Illuminate\Http\Request;

class FuentesApiController
{
    public function __construct(private FuentesService $fuentes, private EsquemaService $esquemas) {}

    public function index(Request $request)
    {
        $fuentes = array_values(array_filter($this->fuentes->contexto($request->user()), fn (array $fuente) => $fuente['habilitada']));
        return RespuestaApi::datos(array_map(fn (array $fuente) => ['id' => (int) $fuente['id'], 'nombre' => $fuente['nombre'], 'habilitada' => true], $fuentes));
    }

    public function esquema(Request $request, string $fuente)
    {
        $id = ConsultasService::id($fuente);
        abort_if($id === null, 404);
        $contexto = $this->esquemas->contextoConsulta($request->user(), $id);
        abort_if($contexto === null, 404);
        return RespuestaApi::datos($contexto);
    }
}
