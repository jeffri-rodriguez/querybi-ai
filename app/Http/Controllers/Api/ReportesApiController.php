<?php

namespace App\Http\Controllers\Api;

use App\Services\ConsultasService;
use App\Services\ReportesService;
use App\Support\RespuestaApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReportesApiController
{
    public function __construct(private ReportesService $reportes) {}

    public function index(Request $request)
    {
        return RespuestaApi::datos($this->reportes->listar($request->user()));
    }

    public function guardar(Request $request)
    {
        $datos = Validator::make($request->json()->all(), [
            'consulta_id' => ['required', 'integer', 'min:1', 'max:4294967295'],
        ])->validate();
        $id = $this->reportes->guardar($request->user(), (int) $datos['consulta_id']);
        return RespuestaApi::datos($this->reportes->abrir($request->user(), $id), 200,
            ['Location' => route('api.v1.reportes.detalle', ['reporte' => $id])]);
    }

    public function mostrar(Request $request, string $reporte)
    {
        return RespuestaApi::datos($this->reportes->abrir($request->user(), $this->id($reporte)));
    }

    public function editar(Request $request, string $reporte)
    {
        $usuario = $request->user();
        $id = $this->id($reporte);
        $this->reportes->abrir($usuario, $id);
        $datos = Validator::make($request->json()->all(), [
            'titulo' => ['sometimes', 'required', 'string', 'min:2', 'max:150'],
            'descripcion' => ['sometimes', 'nullable', 'string', 'max:65535'],
        ])->validate();
        if (!$datos) {
            return RespuestaApi::error('Indica el título o la descripción que deseas modificar.', 422);
        }
        if (isset($datos['titulo'])) {
            $datos['titulo'] = trim($datos['titulo']);
            if (mb_strlen($datos['titulo']) < 2 || str_contains($datos['titulo'], "\0")) {
                return RespuestaApi::error('Revisa el título del reporte.', 422);
            }
        }
        if (array_key_exists('descripcion', $datos)) {
            $descripcion = trim($datos['descripcion'] ?? '');
            if (str_contains($descripcion, "\0") || strlen($descripcion) > 65535) {
                return RespuestaApi::error('Revisa la descripción del reporte.', 422);
            }
            $datos['descripcion'] = $descripcion === '' ? null : $descripcion;
        }
        $this->reportes->actualizar($usuario, $id, $datos);
        return RespuestaApi::datos($this->reportes->abrir($usuario, $id));
    }

    public function eliminar(Request $request, string $reporte)
    {
        $this->reportes->eliminar($request->user(), $this->id($reporte));
        return response()->noContent();
    }

    private function id(string $valor): int
    {
        $id = ConsultasService::id($valor);
        abort_if($id === null, 404);
        return $id;
    }
}
