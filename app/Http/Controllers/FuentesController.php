<?php

namespace App\Http\Controllers;

use App\Services\CatalogoService;
use App\Services\FuentesService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Throwable;

class FuentesController extends Controller
{
    private const RUTA = 'presentacion/administracion/fuentes.php';

    public function __construct(private FuentesService $fuentes) {}

    public function lista(Request $request) { return $this->mostrar($request, 'lista'); }
    public function detalle(Request $request) { return $this->mostrar($request, 'detalle'); }
    public function formulario(Request $request) { return $this->mostrar($request, 'formulario'); }

    private function mostrar(Request $request, string $pantalla)
    {
        $usuario = $request->user();
        $vista = ['pantalla' => $pantalla, 'error' => '', 'guardada' => false];
        try {
            if ($pantalla === 'lista') {
                $buscar = $this->texto($request->query('buscar'));
                $estado = $this->texto($request->query('estado')) ?: 'todos';
                if (mb_strlen($buscar) > 100 || !in_array($estado, ['todos', 'habilitadas', 'deshabilitadas'], true)) {
                    return $this->error(400, 'Filtros no válidos', 'Revisa los filtros del listado.', self::RUTA);
                }
                $vista += ['titulo' => 'Fuentes de datos', 'buscar' => $buscar, 'estado' => $estado,
                    'fuentes' => $this->fuentes->listar($usuario, $buscar, $estado), 'total' => $this->fuentes->total($usuario)];
                return view('administracion.fuentes', ['v' => $vista]);
            }
            $id = CatalogoService::id($request->query('id'));
            if ($request->query->has('id') && $id === null) {
                return $this->error(400, 'Identificador no válido', 'Revisa la dirección solicitada.', self::RUTA);
            }
            $actual = $id === null ? null : $this->fuentes->buscar($usuario, $id);
            if (($id !== null && $actual === null) || ($pantalla === 'detalle' && $id === null)) {
                return $this->error(404, 'Fuente no disponible', 'No se encontró una fuente accesible para tu empresa.', self::RUTA);
            }
            if ($pantalla === 'detalle') {
                $vista += ['titulo' => $actual['nombre'], 'datos' => $actual, 'tablas' => $this->fuentes->tablas($usuario, $id)];
                $vista['guardada'] = (string) $request->session()->pull('fuente_guardada', '') === (string) $id;
                return view('administracion.fuentes', ['v' => $vista]);
            }
            $datos = $actual ?? ['nombre' => '', 'motor' => 'MariaDB', 'servidor' => '127.0.0.1',
                'puerto' => 3306, 'base' => '', 'usuario' => '', 'descripcion' => '', 'habilitada' => true];
            $vista += ['titulo' => $actual === null ? 'Nueva fuente' : 'Editar fuente'];
            if ($request->isMethod('post')) {
                foreach (['nombre', 'motor', 'servidor', 'puerto', 'base', 'usuario', 'descripcion'] as $campo) {
                    $datos[$campo] = $this->texto($request->input($campo));
                }
                $datos['habilitada'] = $request->input('habilitada') === '1';
                $vista['error'] = $this->fuentes->validar($datos);
                if ($request->input('habilitada') !== null && $request->input('habilitada') !== '1') {
                    $vista['error'] = 'Estado de fuente no válido.';
                }
                if ($vista['error'] === '') {
                    try {
                        $guardado = $this->fuentes->guardar($usuario, $datos, $id);
                        return redirect()->route('administracion.fuentes.detalle', ['id' => $guardado], 303)->with('fuente_guardada', $guardado);
                    } catch (QueryException $error) {
                        if ((int) ($error->errorInfo[1] ?? 0) !== 1062) throw $error;
                        $vista['error'] = 'Ya existe una fuente con ese nombre en tu empresa.';
                    }
                }
            }
            $vista += ['datos' => $datos, 'id' => $id];
            return response()->view('administracion.fuentes', ['v' => $vista], $vista['error'] === '' ? 200 : 422);
        } catch (Throwable $error) {
            return $this->fallo($error, 'No se pudo consultar o guardar la fuente. Inténtalo nuevamente.', self::RUTA);
        }
    }
}
