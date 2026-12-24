<?php

namespace App\Http\Controllers;

use App\Services\CatalogoService;
use App\Services\ConexionFuenteService;
use App\Services\FuentesService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use PDOException;
use Throwable;

class FuentesController extends Controller
{
    private const RUTA = 'presentacion/administracion/fuentes.php';

    public function __construct(private FuentesService $fuentes, private ConexionFuenteService $conexion) {}

    public function lista(Request $request) { return $this->mostrar($request, 'lista'); }
    public function detalle(Request $request) { return $this->mostrar($request, 'detalle'); }
    public function formulario(Request $request) { return $this->mostrar($request, 'formulario'); }

    public function probar(Request $request)
    {
        $id = CatalogoService::id($request->input('id'));
        if ($id === null) {
            return $this->error(400, 'Identificador no válido', 'Selecciona una fuente de datos.', self::RUTA);
        }
        try {
            $fuente = $this->fuentes->buscar($request->user(), $id);
            if ($fuente === null) {
                return $this->error(404, 'Fuente no disponible', 'No se encontró una fuente accesible para tu empresa.', self::RUTA);
            }
            if ($fuente['base_reservada']) {
                throw new DomainException('La base interna de QueryBI y las bases del sistema están reservadas.', 422);
            }
            $this->conexion->probar($request->user(), $id);
            $resultado = ['ok' => true, 'mensaje' => 'Conexión de lectura comprobada correctamente.'];
        } catch (DomainException $error) {
            $resultado = ['ok' => false, 'mensaje' => $error->getMessage()];
        } catch (PDOException $error) {
            Log::warning('Falló la prueba de conexión de una fuente.', ['fuente_id' => $id, 'codigo' => $error->getCode()]);
            $resultado = ['ok' => false, 'mensaje' => 'No se pudo conectar. Revisa el servidor, el puerto, la base y las credenciales del usuario lector.'];
        } catch (Throwable $error) {
            return $this->fallo($error, 'No se pudo comprobar la conexión.', self::RUTA);
        }
        return redirect()->route('administracion.fuentes.detalle', ['id' => $id], 303)
            ->with('conexion_prueba', $resultado + ['fuente_id' => $id]);
    }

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
                $vista['credencial_disponible'] = $this->conexion->disponible($usuario, $id);
                $prueba = $request->session()->pull('conexion_prueba');
                $vista['conexion_prueba'] = ($prueba['fuente_id'] ?? null) === $id ? $prueba : null;
                return view('administracion.fuentes', ['v' => $vista]);
            }
            $datos = $actual ?? ['nombre' => '', 'motor' => 'MariaDB', 'servidor' => '127.0.0.1',
                'puerto' => 3306, 'base' => '', 'usuario' => '', 'descripcion' => '', 'habilitada' => true,
                'credencial_guardada' => false, 'referencia_credencial' => null];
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
                $clave = $request->input('clave_conexion');
                $sinClave = $request->input('sin_clave');
                $retirar = $request->input('retirar_credencial');
                if ($clave !== null && (!is_string($clave) || strlen($clave) > 1024 || str_contains($clave, "\0"))) {
                    $vista['error'] = 'Escribe una contraseña de conexión válida de hasta 1024 bytes.';
                } elseif (($sinClave !== null && $sinClave !== '1') || ($retirar !== null && $retirar !== '1')
                    || ($sinClave === '1' && $clave !== null && $clave !== '')
                    || ($retirar === '1' && ($sinClave === '1' || ($clave !== null && $clave !== '')))) {
                    $vista['error'] = 'Selecciona una sola opción para la credencial de conexión.';
                }
                if ($vista['error'] === '') {
                    try {
                        $claveConexion = $sinClave === '1' ? '' : ($clave === '' ? null : $clave);
                        $guardado = $this->fuentes->guardar($usuario, $datos, $id, $claveConexion, $retirar === '1');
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
