<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once dirname(__DIR__, 2) . '/logica-negocio/gestion.php';

function qbi_gestion_datos(string $tipo, ?array $actual): array
{
    return [
        'nombre' => qbi_gestion_texto($_POST, 'nombre'),
        'correo' => strtolower(qbi_gestion_texto($_POST, 'correo')),
        'ruc' => qbi_gestion_texto($_POST, 'ruc'),
        'activo' => ($_POST['activo'] ?? null) === '1',
        'empresa_id' => match ($tipo) {
            'usuarios' => qbi_usuario()['empresa_id'],
            'administradores' => (string) ($actual['empresa_id'] ?? qbi_gestion_texto($_POST, 'empresa_id')),
            default => ''
        }
    ];
}

function qbi_gestion_preparar(string $tipo, string $ruta): array
{
    qbi_requerir([$tipo === 'usuarios' ? 'administrador' : 'superadministrador']);
    $metodo = $_SERVER['REQUEST_METHOD'];
    $accion = array_key_exists('accion', $_GET) ? qbi_gestion_texto($_GET, 'accion') : 'lista';
    if (!in_array($accion, ['lista', 'nuevo', 'editar', 'detalle'], true)) {
        qbi_pagina_error(400, 'Acción no válida', 'Abre el registro desde el listado.', $ruta);
    }

    $formulario = in_array($accion, ['nuevo', 'editar'], true);
    $metodos = $formulario ? ['GET', 'POST'] : ['GET'];
    if (!in_array($metodo, $metodos, true)) {
        header('Allow: ' . implode(', ', $metodos));
        qbi_pagina_error(405, 'Método no permitido', 'Usa las opciones del listado.', $ruta);
    }
    if ($metodo === 'POST' && !qbi_token_valido($_POST['token'] ?? null)) {
        qbi_pagina_error(403, 'Solicitud no válida', 'Abre el formulario e inténtalo de nuevo.', $ruta);
    }

    $idNecesario = in_array($accion, ['editar', 'detalle'], true);
    $id = $idNecesario ? qbi_gestion_id(qbi_gestion_texto($_GET, 'id')) : null;
    if ($idNecesario && $id === null) {
        qbi_pagina_error(400, 'Identificador no válido', 'Abre el registro desde el listado.', $ruta);
    }

    try {
        if ($accion === 'lista') {
            $buscar = qbi_gestion_texto($_GET, 'buscar');
            $estado = array_key_exists('estado', $_GET) ? qbi_gestion_texto($_GET, 'estado') : 'todos';
            $largo = preg_match_all('/./us', $buscar);
            if ($largo === false || $largo > 100 || !in_array($estado, ['todos', 'activos', 'inactivos'], true)) {
                qbi_pagina_error(400, 'Filtros no válidos', 'Revisa los filtros del listado.', $ruta);
            }
            return ['accion' => $accion, 'buscar' => $buscar, 'estado' => $estado,
                'registros' => qbi_gestion_registros($tipo, null, $buscar, $estado)];
        }

        $actual = $id === null ? null : (qbi_gestion_registros($tipo, $id, '', 'todos')[0] ?? null);
        if ($id !== null && $actual === null) {
            qbi_pagina_error(404, 'Registro no disponible', 'El registro solicitado no está disponible.', $ruta);
        }
        if ($accion === 'detalle') {
            $guardado = ($_SESSION['gestion_guardada'] ?? null) === [$tipo, $id];
            if ($guardado) {
                unset($_SESSION['gestion_guardada']);
            }
            return ['accion' => $accion, 'datos' => $actual, 'guardado' => $guardado];
        }

        $datos = $actual ?? ['nombre' => '', 'correo' => '', 'ruc' => '', 'activo' => true, 'empresa_id' => ''];
        $mensaje = '';
        if ($metodo === 'POST') {
            $datos = qbi_gestion_datos($tipo, $actual);
            $clave = is_string($_POST['clave'] ?? null) ? $_POST['clave'] : '';
            $mensaje = qbi_gestion_validar($tipo, $datos, $actual, $clave, $_POST['activo'] ?? null);
            if ($mensaje === '') {
                try {
                    $guardado = qbi_gestion_guardar($tipo, $datos, $actual, $clave);
                    $_SESSION['gestion_guardada'] = [$tipo, $guardado];
                    qbi_redirigir($ruta . '?accion=detalle&id=' . $guardado);
                } catch (DomainException $error) {
                    $mensaje = $error->getMessage();
                } catch (PDOException $error) {
                    if ((int) ($error->errorInfo[1] ?? 0) !== 1062) {
                        throw $error;
                    }
                    $mensaje = $tipo === 'empresas'
                        ? 'Ya existe una empresa con ese nombre o RUC.'
                        : 'Ya existe una cuenta con ese correo.';
                }
            }
            http_response_code(422);
        }
        $empresas = $tipo === 'administradores' && $actual === null
            ? qbi_gestion_registros('empresas', null, '', 'todos') : [];
        return ['accion' => $accion, 'id' => $id, 'datos' => $datos, 'actual' => $actual,
            'error' => $mensaje, 'empresas' => $empresas];
    } catch (Throwable $error) {
        qbi_registrar_error_bd($error);
        qbi_pagina_error(503, 'Servicio no disponible', 'No se pudo consultar o guardar el registro.', $ruta);
    }
}
