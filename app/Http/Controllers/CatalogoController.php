<?php

namespace App\Http\Controllers;

use App\Services\CatalogoService;
use App\Services\EsquemaService;
use App\Services\FuentesService;
use DomainException;
use Illuminate\Http\Request;
use Throwable;

class CatalogoController extends Controller
{
    public function __construct(private CatalogoService $catalogo, private EsquemaService $esquemas, private FuentesService $fuentes) {}

    public function index(Request $request)
    {
        $usuario = $request->user();
        $destino = 'presentacion/administracion/esquema.php';
        $fuenteId = CatalogoService::id($request->query('fuente'));
        $tipo = $this->texto($request->query('tipo'));
        $id = CatalogoService::id($request->query('id'));
        if ($fuenteId === null || !in_array($tipo, ['tabla', 'campo', 'relacion'], true) || ($request->query->has('id') && $id === null)) {
            return $this->error(400, 'Solicitud no válida', 'Selecciona un registro del esquema.', $destino);
        }
        $destino .= '?fuente=' . $fuenteId;
        try {
            $fuente = $this->fuentes->buscar($usuario, $fuenteId);
            if ($fuente === null) {
                throw new DomainException('No hay una fuente accesible con ese identificador.', 404);
            }
            if (!$fuente['habilitada']) {
                throw new DomainException('Habilita la fuente para modificar su catálogo.', 409);
            }
            $esquema = $this->esquemas->leer($usuario, $fuenteId);
            $campos = $this->catalogo->campos($esquema);
            $registro = $this->catalogo->registro($tipo, $id, $esquema, $campos);
            if ($request->isMethod('get') && (($tipo === 'campo' && !$esquema['tablas']) || ($tipo === 'relacion' && count($campos) < 2))) {
                throw new DomainException('Registra primero las tablas y los campos necesarios en la fuente.', 409);
            }
            $datos = $this->datos($request, $tipo, $registro);
            $mensaje = '';
            if ($request->isMethod('post')) {
                try {
                    $this->catalogo->guardar($usuario, $fuenteId, $tipo, $id, $this->texto($request->input('revision')), $datos);
                    return redirect()->route('administracion.esquema', ['fuente' => $fuenteId], 303)->with('catalogo_esquema_guardado', $fuenteId);
                } catch (DomainException $error) {
                    if ($error->getCode() !== 422) throw $error;
                    $mensaje = $error->getMessage();
                }
            }
            $vista = compact('fuente', 'tipo', 'id', 'registro', 'datos') + ['tablas' => $esquema['tablas'],
                'error' => $mensaje, 'revision' => $this->esquemas->revision($fuente, $esquema)];
            $nombreTipo = ['tabla' => 'tabla', 'campo' => 'campo', 'relacion' => 'relación'][$tipo];
            $titulo = ($id === null ? 'Registrar ' : 'Editar ') . $nombreTipo;
            $volver = route('administracion.esquema', ['fuente' => $fuenteId]);
            $accion = route('administracion.catalogo', array_filter(['fuente' => $fuenteId, 'tipo' => $tipo, 'id' => $id], fn ($v) => $v !== null));
            return response()->view('administracion.catalogo-esquema', compact('vista', 'fuente', 'tipo', 'id', 'datos', 'nombreTipo', 'titulo', 'volver', 'accion'), $mensaje === '' ? 200 : 422);
        } catch (DomainException $error) {
            return $this->error($error->getCode(), 'Catálogo no disponible', $error->getMessage(), $destino);
        } catch (Throwable $error) {
            return $this->fallo($error, 'No se pudo cargar o guardar el catálogo.', $destino);
        }
    }

    private function datos(Request $request, string $tipo, ?array $registro): array
    {
        if ($request->isMethod('post')) {
            $datos = [];
            foreach (['nombre', 'descripcion', 'tabla_id', 'tipo', 'cardinalidad'] as $campo) {
                $datos[$campo] = $this->texto($request->input($campo));
            }
            foreach (['permite_nulos', 'es_clave_primaria'] as $campo) {
                $datos[$campo] = $request->input($campo) === '1';
            }
            foreach (['referencias', 'foraneas'] as $campo) {
                $datos[$campo] = is_array($request->input($campo)) ? $request->input($campo) : [];
            }
            return $datos;
        }
        if ($tipo === 'relacion' && $registro !== null) {
            $registro['referencias'] = array_column($registro['partes'], 'referencia_id');
            $registro['foraneas'] = array_column($registro['partes'], 'foranea_id');
        }
        return ($registro ?? []) + ['nombre' => '', 'descripcion' => '', 'tabla_id' => '', 'tipo' => '',
            'permite_nulos' => false, 'es_clave_primaria' => false, 'cardinalidad' => '1:N', 'referencias' => [''], 'foraneas' => ['']];
    }
}
