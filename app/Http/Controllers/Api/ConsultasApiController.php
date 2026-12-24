<?php

namespace App\Http\Controllers\Api;

use App\Models\Usuario;
use App\Services\ConsultasService;
use App\Services\EjecucionConsultaService;
use App\Services\FlujoConsultaService;
use App\Support\RespuestaApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ConsultasApiController
{
    public function __construct(private ConsultasService $consultas, private FlujoConsultaService $flujo,
        private EjecucionConsultaService $ejecucion) {}

    public function index(Request $request)
    {
        $filtros = Validator::make($request->query(), [
            'buscar' => ['nullable', 'string', 'max:1000'],
            'estado' => ['sometimes', 'string', Rule::in(ConsultasService::ESTADOS_HISTORIAL)],
            'pagina' => ['sometimes', 'integer', 'min:1', 'max:4294967295'],
        ])->validate();
        [$registros, $total, $pagina, $paginas] = $this->consultas->historial($request->user(),
            $filtros['buscar'] ?? '', $filtros['estado'] ?? 'Todos', (int) ($filtros['pagina'] ?? 1));
        return RespuestaApi::datos(['consultas' => $registros, 'total' => $total, 'pagina' => $pagina, 'paginas' => $paginas]);
    }

    public function guardar(Request $request)
    {
        $datos = Validator::make($request->json()->all(), [
            'fuente_id' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'pregunta' => ['required', 'string', 'min:5', 'max:1000'],
        ], ['fuente_id.*' => 'Selecciona una fuente de datos válida.', 'pregunta.*' => 'Escribe una pregunta de entre 5 y 1000 caracteres.'])->validate();
        if (str_contains($datos['pregunta'], "\0")) {
            return RespuestaApi::error('La pregunta contiene caracteres no válidos.', 422);
        }
        $id = $this->flujo->registrar($request->user(), (int) $datos['fuente_id'], trim($datos['pregunta']));
        if ($id === null) {
            return RespuestaApi::error('Selecciona una fuente habilitada de tu empresa.', 422);
        }
        return RespuestaApi::datos($this->detalle($request->user(), $id), 201,
            ['Location' => route('api.v1.consultas.detalle', ['consulta' => $id])]);
    }

    public function mostrar(Request $request, string $consulta)
    {
        return RespuestaApi::datos($this->detalle($request->user(), $this->id($consulta)));
    }

    public function resultado(Request $request, string $consulta)
    {
        $id = $this->id($consulta);
        $this->flujo->abrir($request->user(), $id);
        $resultado = $this->consultas->resultado($request->user(), $id);
        abort_if($resultado === null, 404);
        return RespuestaApi::datos($resultado);
    }

    public function validar(Request $request, string $consulta)
    {
        $id = $this->id($consulta);
        $this->flujo->validarPendiente($request->user(), $id);
        return RespuestaApi::datos($this->detalle($request->user(), $id));
    }

    public function ejecutar(Request $request, string $consulta)
    {
        $id = $this->id($consulta);
        $this->ejecucion->ejecutar($request->user(), $id);
        return RespuestaApi::datos($this->detalle($request->user(), $id));
    }

    private function id(string $valor): int
    {
        $id = ConsultasService::id($valor);
        abort_if($id === null, 404);
        return $id;
    }

    private function detalle(Usuario $usuario, int $id): array
    {
        $consulta = $this->flujo->abrir($usuario, $id);
        return $consulta + ['resultado' => $this->consultas->resultado($usuario, $id)];
    }
}
