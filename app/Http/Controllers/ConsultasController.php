<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Services\ConsultasService;
use App\Services\EjecucionConsultaService;
use App\Services\FuentesService;
use App\Services\GeneracionConsultaService;
use App\Services\LecturaService;
use App\Services\ValidadorConsultaService;
use DomainException;
use Illuminate\Http\Request;
use Throwable;

class ConsultasController extends Controller
{
    public function __construct(private ConsultasService $consultas, private FuentesService $fuentes,
        private LecturaService $lecturas, private GeneracionConsultaService $generacion,
        private ValidadorConsultaService $validador, private EjecucionConsultaService $ejecucion) {}

    public function index(Request $request)
    {
        $usuario = $request->user();
        try {
            $fuentes = array_column(array_filter($this->fuentes->contexto($usuario), fn (array $fuente) => $fuente['habilitada']), null, 'id');
            $preguntasDemo = isset($fuentes[ConsultasService::FUENTE_EJEMPLOS]) ? $this->lecturas->preguntasDisponibles() : [];
            $iaDisponible = $this->generacion->disponible();
            $pregunta = '';
            $fuenteId = count($fuentes) === 1 ? (int) array_key_first($fuentes) : null;
            $error = '';
            if ($request->isMethod('post')) {
                $pregunta = $this->texto($request->input('pregunta'));
                $fuenteId = ConsultasService::id($request->input('fuente'));
                if (mb_strlen($pregunta) < 5 || mb_strlen($pregunta) > 1000 || str_contains($pregunta, "\0")) {
                    $error = 'Escribe una pregunta de entre 5 y 1000 caracteres.';
                } elseif ($fuenteId === null || !isset($fuentes[$fuenteId])) {
                    $error = 'Selecciona una fuente habilitada de tu empresa.';
                } else {
                    if ($iaDisponible) {
                        $id = $this->generacion->registrar($usuario, $fuenteId, $pregunta);
                    } else {
                        $consulta = $fuenteId === ConsultasService::FUENTE_EJEMPLOS ? $this->lecturas->reconocer($pregunta, $preguntasDemo) : null;
                        $id = $consulta === null ? $this->consultas->guardar($usuario, $fuenteId, $pregunta)
                            : $this->lecturas->ejecutar($usuario, $consulta, $pregunta);
                    }
                    if ($id !== null) {
                        $request->session()->flash('consulta_guardada', $id);
                        return redirect()->route('aplicacion.detalle', ['consulta' => $id], 303);
                    }
                    $error = 'Selecciona una fuente habilitada de tu empresa.';
                }
            } else {
                $clave = $request->query('ejemplo');
                if (is_string($clave) && isset($preguntasDemo[$clave])) {
                    $pregunta = $preguntasDemo[$clave]['pregunta'];
                    $fuenteId = ConsultasService::FUENTE_EJEMPLOS;
                }
            }
            return response()->view('aplicacion.consultas', compact('fuentes', 'preguntasDemo', 'pregunta', 'fuenteId', 'error', 'iaDisponible'), $error === '' ? 200 : 422);
        } catch (Throwable $fallo) {
            return $this->fallo($fallo, 'No se pudo cargar o registrar la pregunta.', 'presentacion/aplicacion/consultas.php');
        }
    }

    public function historial(Request $request)
    {
        $estados = ['Todos', 'Pendiente', 'Completada', 'Sin resultados', 'Rechazada', 'Error', 'Ejemplo listo', 'Ejemplo sin resultados'];
        $buscar = $this->texto($request->query('buscar', ''));
        $estado = $request->query('estado', 'Todos');
        $pagina = ConsultasService::id($request->query('pagina', '1'));
        if (!is_string($request->query('buscar', '')) || mb_strlen($buscar) > 1000 || !in_array($estado, $estados, true) || $pagina === null) {
            return $this->error(400, 'Filtros no válidos', 'Revisa los filtros del historial.', 'presentacion/aplicacion/historial.php');
        }
        try {
            [$registros, $total, $pagina, $paginas] = $this->consultas->historial($request->user(), $buscar, $estado, $pagina);
            $enlacePagina = fn (int $n) => route('aplicacion.historial', ['buscar' => $buscar, 'estado' => $estado, 'pagina' => $n]);
            $leyenda = 'Consultas de tu cuenta';
            $vacio = 'No hay registros para los filtros seleccionados.';
            return view('aplicacion.historial', compact('registros', 'total', 'pagina', 'paginas', 'estados', 'buscar', 'estado', 'enlacePagina', 'leyenda', 'vacio'));
        } catch (Throwable $error) {
            return $this->fallo($error, 'No se pudo cargar el historial.', 'presentacion/aplicacion/panel.php');
        }
    }

    private function abrir(Usuario $usuario, mixed $valor): array
    {
        $id = ConsultasService::id($valor);
        if ($id === null) {
            throw new DomainException('Abre una consulta desde tu historial.', 400);
        }
        return $this->consultas->buscar($usuario, $id)
            ?? throw new DomainException('La consulta solicitada no está disponible en tu historial.', 404);
    }

    public function validar(Request $request)
    {
        try {
            $usuario = $request->user();
            $fila = $this->abrir($usuario, $request->input('consulta'));
            if ($fila['metodo_ia'] === null || $fila['sql_generado'] === null
                || $fila['estado'] !== 'Pendiente' || $fila['estado_validacion'] !== 'Pendiente') {
                throw new DomainException('Esta consulta no tiene una validación de IA pendiente.', 409);
            }
            $id = (int) $fila['id'];
            $validacion = $this->validador->validar($usuario, (int) $fila['fuente_id'], $fila['sql_generado']);
            if (!$this->consultas->actualizarValidacion($usuario, $id, $fila['sql_generado'], $validacion)) {
                throw new DomainException('La consulta cambió durante la validación. Vuelve a abrir su detalle.', 409);
            }
            return redirect()->route('aplicacion.detalle', ['consulta' => $id], 303)->with('consulta_guardada', $id);
        } catch (DomainException $error) {
            return $this->error($error->getCode(), 'No se pudo validar la consulta', $error->getMessage(), 'presentacion/aplicacion/historial.php');
        } catch (Throwable $error) {
            return $this->fallo($error, 'No se pudo comprobar la consulta.', 'presentacion/aplicacion/historial.php');
        }
    }

    public function ejecutar(Request $request)
    {
        try {
            $id = ConsultasService::id($request->input('consulta'));
            if ($id === null) {
                throw new DomainException('Abre una consulta desde tu historial.', 400);
            }
            $this->ejecucion->ejecutar($request->user(), $id);
            return redirect()->route('aplicacion.detalle', ['consulta' => $id], 303)->with('consulta_guardada', $id);
        } catch (DomainException $error) {
            return $this->error($error->getCode(), 'No se pudo ejecutar la consulta', $error->getMessage(), 'presentacion/aplicacion/historial.php');
        } catch (Throwable $error) {
            return $this->fallo($error, 'No se pudo ejecutar o guardar el resultado de la consulta.', 'presentacion/aplicacion/historial.php');
        }
    }

    public function detalle(Request $request)
    {
        try {
            $fila = $this->abrir($request->user(), $request->query('consulta'));
            $esEjemplo = $fila['tipo'] === 'ejemplo';
            $esIA = $fila['metodo_ia'] !== null;
            $ejemploDisponible = $esEjemplo && isset($this->consultas->ejemplos()[$fila['ejemplo_clave'] ?? '']);
            $esEjecucion = $esEjemplo ? $fila['estado_validacion'] !== 'No aplica' : ($esIA
                ? $fila['estado_validacion'] === 'Valida' && $fila['estado'] !== 'Pendiente'
                : in_array($fila['estado_validacion'], ['Valida', 'Rechazada'], true));
            $resultado = !$esEjemplo && in_array($fila['estado'], ['Completada', 'Sin resultados'], true)
                ? $this->consultas->resultado($request->user(), (int) $fila['id']) : null;
            $id = (int) $fila['id'];
            $guardada = $request->session()->pull('consulta_guardada') === $id;
            return view('aplicacion.detalle-consulta', compact('fila', 'esEjemplo', 'esIA', 'ejemploDisponible', 'esEjecucion', 'resultado', 'id', 'guardada'));
        } catch (DomainException $error) {
            return $this->error($error->getCode(), 'Consulta no disponible', $error->getMessage(), 'presentacion/aplicacion/historial.php');
        } catch (Throwable $error) {
            return $this->fallo($error, 'No se pudo cargar la consulta.', 'presentacion/aplicacion/historial.php');
        }
    }

    public function ejemplos(Request $request)
    {
        $usuario = $request->user();
        $error = '';
        try {
            $ejemplos = $this->consultas->ejemplos();
            $fuenteDemo = $this->fuentes->buscar($usuario, ConsultasService::FUENTE_EJEMPLOS);
            $lecturaDisponible = $this->lecturas->disponible($usuario, $fuenteDemo);
            $clave = $request->query('ejemplo', 'mensual');
            $registro = null;
            if ($request->isMethod('post')) {
                $clave = $request->input('ejemplo');
                $accion = $request->input('accion', 'preparado');
                if (!is_string($clave) || !isset($ejemplos[$clave]) || !in_array($accion, ['preparado', 'ejecutar'], true)) {
                    $error = 'Selecciona un ejemplo disponible.';
                } else {
                    $ejemplo = $ejemplos[$clave];
                    try {
                        $id = $accion === 'ejecutar' ? $this->lecturas->ejecutar($usuario, $ejemplo)
                            : $this->consultas->guardar($usuario, ConsultasService::FUENTE_EJEMPLOS, $ejemplo['pregunta'], $ejemplo);
                        if ($id !== null) {
                            return redirect()->route('aplicacion.ejemplos', ['consulta' => $id], 303);
                        }
                        $error = 'Tienda Demo no está habilitada para tu empresa.';
                    } catch (DomainException $rechazo) {
                        $error = $rechazo->getMessage();
                    }
                }
            } elseif ($request->query->has('consulta')) {
                $registro = $this->abrir($usuario, $request->query('consulta'));
                $clave = $registro['ejemplo_clave'] ?? '';
                if ($registro['tipo'] !== 'ejemplo' || !isset($ejemplos[$clave])) {
                    throw new DomainException('El registro no tiene un ejemplo para abrir.', 404);
                }
            }
            $clave = is_string($clave) && isset($ejemplos[$clave]) ? $clave : 'mensual';
            $resultado = null;
            if ($registro) {
                if ($registro['estado_validacion'] === 'No aplica') {
                    $resultado = $ejemplos[$clave];
                    $guardado = $this->consultas->resultado($usuario, (int) $registro['id']);
                    if ($guardado !== null) {
                        $resultado['columnas'] = $guardado['columnas'];
                        $resultado['filas'] = $guardado['filas'];
                    }
                } else {
                    $resultado = $this->lecturas->resultado($usuario, $registro, $ejemplos[$clave]);
                }
            }
            $datosEjemplo = ['preguntas' => array_map(fn ($item) => $item['pregunta'], $ejemplos), 'resultado' => $resultado];
            return response()->view('aplicacion.ejemplos', compact('error', 'ejemplos', 'fuenteDemo', 'lecturaDisponible', 'clave', 'registro', 'resultado', 'datosEjemplo'), $error === '' ? 200 : 422);
        } catch (DomainException $error) {
            return $this->error($error->getCode(), 'Ejemplo no disponible', $error->getMessage(), 'presentacion/aplicacion/ejemplos.php');
        } catch (Throwable $fallo) {
            return $this->fallo($fallo, 'No se pudo cargar o guardar el ejemplo.', 'presentacion/aplicacion/historial.php');
        }
    }
}
