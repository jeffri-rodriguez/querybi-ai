<?php

namespace App\Http\Controllers;

use App\Services\CatalogoService;
use App\Services\GestionService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Throwable;

class GestionController extends Controller
{
    public function __construct(private GestionService $gestion) {}

    public function empresas(Request $request) { return $this->mostrar($request, 'empresas', 'presentacion/plataforma/empresas.php', 'Empresas'); }
    public function administradores(Request $request) { return $this->mostrar($request, 'administradores', 'presentacion/plataforma/administradores.php', 'Administradores de empresa'); }
    public function usuarios(Request $request) { return $this->mostrar($request, 'usuarios', 'presentacion/administracion/usuarios.php', 'Usuarios de empresa'); }

    private function mostrar(Request $request, string $tipoGestion, string $rutaGestion, string $tituloGestion)
    {
        $usuario = $request->user();
        $accion = $this->texto($request->query('accion', 'lista'));
        if (!in_array($accion, ['lista', 'nuevo', 'editar', 'detalle'], true)) {
            return $this->error(400, 'Acción no válida', 'Abre el registro desde el listado.', $rutaGestion);
        }
        if ($request->isMethod('post') && !in_array($accion, ['nuevo', 'editar'], true)) {
            return $this->error(405, 'Método no permitido', 'Usa las opciones del listado.', $rutaGestion);
        }
        $id = in_array($accion, ['editar', 'detalle'], true) ? CatalogoService::id($request->query('id')) : null;
        if (in_array($accion, ['editar', 'detalle'], true) && $id === null) {
            return $this->error(400, 'Identificador no válido', 'Abre el registro desde el listado.', $rutaGestion);
        }
        $estadoHttp = 200;
        try {
            if ($accion === 'lista') {
                $buscar = $this->texto($request->query('buscar'));
                $estado = $this->texto($request->query('estado', 'todos'));
                if (mb_strlen($buscar) > 100 || !in_array($estado, ['todos', 'activos', 'inactivos'], true)) {
                    return $this->error(400, 'Filtros no válidos', 'Revisa los filtros del listado.', $rutaGestion);
                }
                $vista = ['accion' => $accion, 'buscar' => $buscar, 'estado' => $estado,
                    'registros' => $this->gestion->registros($usuario, $tipoGestion, null, $buscar, $estado)];
            } else {
                $actual = $id === null ? null : ($this->gestion->registros($usuario, $tipoGestion, $id, '', 'todos')[0] ?? null);
                if ($id !== null && $actual === null) {
                    return $this->error(404, 'Registro no disponible', 'El registro solicitado no está disponible.', $rutaGestion);
                }
                if ($accion === 'detalle') {
                    $vista = ['accion' => $accion, 'datos' => $actual,
                        'guardado' => $request->session()->pull('gestion_guardada') === [$tipoGestion, $id]];
                } else {
                    $datos = $actual ?? ['nombre' => '', 'correo' => '', 'ruc' => '', 'activo' => true, 'empresa_id' => ''];
                    $mensaje = '';
                    if ($request->isMethod('post')) {
                        $datos = ['nombre' => $this->texto($request->input('nombre')), 'correo' => strtolower($this->texto($request->input('correo'))),
                            'ruc' => $this->texto($request->input('ruc')), 'activo' => $request->input('activo') === '1',
                            'empresa_id' => match ($tipoGestion) {
                                'usuarios' => (string) $usuario->empresa_id,
                                'administradores' => (string) ($actual['empresa_id'] ?? $this->texto($request->input('empresa_id'))),
                                default => '',
                            }];
                        $clave = is_string($request->input('clave')) ? $request->input('clave') : '';
                        $mensaje = $this->gestion->validar($tipoGestion, $datos, $actual, $clave, $request->input('activo'));
                        if ($mensaje === '') {
                            try {
                                $guardado = $this->gestion->guardar($usuario, $tipoGestion, $datos, $actual, $clave);
                                return redirect()->to(url($rutaGestion) . '?accion=detalle&id=' . $guardado, 303)
                                    ->with('gestion_guardada', [$tipoGestion, $guardado]);
                            } catch (DomainException $error) {
                                $mensaje = $error->getMessage();
                            } catch (QueryException $error) {
                                if ((int) ($error->errorInfo[1] ?? 0) !== 1062) throw $error;
                                $mensaje = $tipoGestion === 'empresas' ? 'Ya existe una empresa con ese nombre o RUC.' : 'Ya existe una cuenta con ese correo.';
                            }
                        }
                        $estadoHttp = 422;
                    }
                    $empresas = $tipoGestion === 'administradores' && $actual === null
                        ? $this->gestion->registros($usuario, 'empresas', null, '', 'todos') : [];
                    $vista = ['accion' => $accion, 'id' => $id, 'datos' => $datos, 'actual' => $actual, 'error' => $mensaje, 'empresas' => $empresas];
                }
            }
            $base = url($rutaGestion);
            $esEmpresa = $tipoGestion === 'empresas';
            $esAdministrador = $tipoGestion === 'administradores';
            $entidad = $esEmpresa ? 'empresa' : ($esAdministrador ? 'administrador' : 'usuario');
            $titulo = match ($accion) {
                'nuevo' => 'Registrar ' . $entidad, 'editar' => 'Editar ' . $entidad, 'detalle' => 'Detalle de ' . $entidad, default => $tituloGestion,
            };
            return response()->view('compartido.gestion', compact('vista', 'base', 'esEmpresa', 'esAdministrador', 'entidad', 'accion', 'titulo', 'tipoGestion', 'rutaGestion', 'tituloGestion'), $estadoHttp);
        } catch (Throwable $error) {
            return $this->fallo($error, 'No se pudo consultar o guardar el registro.', $rutaGestion);
        }
    }
}
