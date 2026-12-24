<?php

namespace App\Http\Controllers;

use App\Services\ConsultasService;
use App\Services\EvaluacionIaService;
use App\Services\GeminiSqlService;
use DomainException;
use Illuminate\Http\Request;
use Throwable;

class EvaluacionIaController extends Controller
{
    public function __construct(private EvaluacionIaService $evaluacion, private GeminiSqlService $gemini) {}

    public function index(Request $request)
    {
        $usuario = $request->user();
        $ruta = 'presentacion/administracion/evaluacion-ia.php';
        try {
            if ($request->isMethod('post')) {
                $id = $this->evaluacion->ejecutar($usuario, $this->texto($request->input('caso')), $this->texto($request->input('metodo')));
                return redirect()->route('administracion.evaluacion', ['evaluacion' => $id], 303)->with('evaluacion_mensaje', 'Evaluación registrada.');
            }

            $casos = $this->evaluacion->casos();
            $metodos = GeminiSqlService::METODOS;
            $caso = $this->texto($request->query('caso'));
            if ($caso !== '' && !isset($casos[$caso])) {
                throw new DomainException('El caso solicitado no existe.', 404);
            }
            $detalle = null;
            foreach (['descargar', 'evaluacion'] as $parametro) {
                if (!$request->query->has($parametro)) continue;
                $id = ConsultasService::id($request->query($parametro));
                $detalle = $id === null ? null : $this->evaluacion->buscar($usuario, $id);
                if ($detalle === null) {
                    throw new DomainException('La evaluación solicitada no está disponible.', 404);
                }
                if ($parametro === 'descargar') {
                    return response()->json($detalle->toArray(), 200, [
                        'Content-Disposition' => 'attachment; filename="evaluacion-querybi-' . $id . '.json"',
                        'X-Content-Type-Options' => 'nosniff',
                    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                }
            }
            $listado = $this->evaluacion->listado($usuario, $caso);
            $resumen = $this->evaluacion->resumen($usuario, $caso);
            $fuenteDisponible = $this->evaluacion->disponible($usuario);
            $iaDisponible = $this->gemini->disponible();
            $modelo = $this->gemini->modelo();
            return view('administracion.evaluacion-ia', compact('casos', 'metodos', 'caso', 'detalle', 'listado', 'resumen',
                'fuenteDisponible', 'iaDisponible', 'modelo'));
        } catch (DomainException $error) {
            return $this->error($error->getCode() ?: 422, 'No se pudo completar la evaluación', $error->getMessage(), $ruta);
        } catch (Throwable $error) {
            return $this->fallo($error, 'No se pudo consultar o guardar la evaluación.', $ruta);
        }
    }
}
