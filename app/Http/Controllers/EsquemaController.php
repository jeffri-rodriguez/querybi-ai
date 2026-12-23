<?php

namespace App\Http\Controllers;

use App\Services\CatalogoService;
use App\Services\EsquemaService;
use App\Services\FuentesService;
use DomainException;
use Illuminate\Http\Request;
use Throwable;

class EsquemaController extends Controller
{
    private const RUTA = 'presentacion/administracion/esquema.php';

    public function __construct(private FuentesService $fuentes, private EsquemaService $esquemas) {}

    public function index(Request $request)
    {
        $usuario = $request->user();
        try {
            $fuentes = $this->fuentes->contexto($usuario);
            $id = null;
            if ($request->isMethod('post') || $request->query->has('fuente')) {
                $id = CatalogoService::id($request->query('fuente'));
                if ($id === null) {
                    return $this->error(400, 'Identificador no válido', 'Selecciona una fuente del catálogo.', self::RUTA);
                }
            } elseif ($fuentes) {
                $id = (int) $fuentes[0]['id'];
            }
            $vista = ['fuentes' => $fuentes, 'fuente' => null, 'error' => '', 'guardado' => false, 'catalogo_guardado' => false];
            if ($id === null) {
                return view('administracion.esquema', ['vista' => $vista, 'fuente' => null, 'editable' => false]);
            }
            $estado = 200;
            if ($request->isMethod('post')) {
                try {
                    $this->esquemas->guardar($usuario, $id, $this->texto($request->input('revision')), $this->texto($request->input('seleccion')));
                    return redirect()->route('administracion.esquema', ['fuente' => $id], 303)->with('esquema_guardado', $id);
                } catch (DomainException $error) {
                    if ($error->getCode() === 404) {
                        return $this->error(404, 'Fuente no disponible', $error->getMessage(), self::RUTA);
                    }
                    $estado = $error->getCode();
                    $vista['error'] = $error->getMessage();
                }
            }
            $fuente = $this->fuentes->buscar($usuario, $id);
            if ($fuente === null) {
                return $this->error(404, 'Fuente no disponible', 'No hay una fuente accesible con ese identificador.', self::RUTA);
            }
            $esquema = $this->esquemas->leer($usuario, $id);
            $vista['fuente'] = $fuente;
            $vista['guardado'] = $request->session()->pull('esquema_guardado') === $id;
            $vista['catalogo_guardado'] = $request->session()->pull('catalogo_esquema_guardado') === $id;
            $vista += ['esquema' => $esquema, 'autorizado' => $this->esquemas->autorizado($esquema, (bool) $fuente['habilitada']),
                'revision' => $this->esquemas->revision($fuente, $esquema)];
            return response()->view('administracion.esquema', ['vista' => $vista, 'fuente' => $fuente, 'editable' => (bool) $fuente['habilitada']], $estado);
        } catch (Throwable $error) {
            return $this->fallo($error, 'No se pudo cargar o guardar el esquema.', 'presentacion/administracion/fuentes.php');
        }
    }
}
