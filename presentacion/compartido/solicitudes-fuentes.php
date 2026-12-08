<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once dirname(__DIR__, 2) . '/logica-negocio/fuentes.php';

function qbi_preparar_fuentes(string $pantalla): array
{
    qbi_requerir(['administrador']);
    $metodos = $pantalla === 'formulario' ? ['GET', 'POST'] : ['GET'];
    if (!in_array($_SERVER['REQUEST_METHOD'], $metodos, true)) {
        header('Allow: ' . implode(', ', $metodos));
        qbi_pagina_error(405, 'Método no permitido', 'Utiliza los enlaces y formularios de la página.', 'presentacion/administracion/fuentes.php');
    }
    $vista = ['pantalla' => $pantalla, 'error' => '', 'guardada' => false];
    try {
        if ($pantalla === 'lista') {
            $buscar = qbi_fuentes_texto($_GET, 'buscar');
            $estado = qbi_fuentes_texto($_GET, 'estado') ?: 'todos';
            if (qbi_fuentes_largo($buscar) < 0 || qbi_fuentes_largo($buscar) > 100
                || !in_array($estado, ['todos', 'habilitadas', 'deshabilitadas'], true)) {
                qbi_pagina_error(400, 'Filtros no válidos', 'Revisa los filtros del listado.', 'presentacion/administracion/fuentes.php');
            }
            $vista += ['titulo' => 'Fuentes de datos', 'buscar' => $buscar, 'estado' => $estado,
                'fuentes' => qbi_fuentes_lista($buscar, $estado)];
            $vista['total'] = qbi_fuentes_total();
            return $vista;
        }

        $id = null;
        if (array_key_exists('id', $_GET)) {
            $valor = is_string($_GET['id']) ? $_GET['id'] : '';
            $id = filter_var($valor, FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
            if ($id === false) {
                qbi_pagina_error(400, 'Identificador no válido', 'Revisa la dirección solicitada.', 'presentacion/administracion/fuentes.php');
            }
        }
        $actual = $id === null ? null : qbi_fuentes_buscar($id);
        if (($id !== null && $actual === null) || ($pantalla === 'detalle' && $id === null)) {
            qbi_pagina_error(404, 'Fuente no disponible', 'No se encontró una fuente accesible para tu empresa.', 'presentacion/administracion/fuentes.php');
        }
        if ($pantalla === 'detalle') {
            $vista += ['titulo' => $actual['nombre'], 'datos' => $actual];
            $vista['guardada'] = (string) ($_SESSION['fuente_guardada'] ?? '') === (string) $id;
            if ($vista['guardada']) unset($_SESSION['fuente_guardada']);
            $vista['tablas'] = qbi_fuentes_tablas($id);
            return $vista;
        }

        $datos = $actual ?? ['nombre' => '', 'motor' => 'MariaDB', 'servidor' => '127.0.0.1',
            'puerto' => 3306, 'base' => '', 'usuario' => '', 'descripcion' => '', 'habilitada' => true];
        $vista += ['titulo' => $actual === null ? 'Nueva fuente' : 'Editar fuente'];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!qbi_token_valido($_POST['token'] ?? null)) {
                qbi_pagina_error(403, 'Solicitud no válida', 'Vuelve al formulario e inténtalo otra vez.', 'presentacion/administracion/fuentes.php');
            }
            foreach (['nombre', 'motor', 'servidor', 'puerto', 'base', 'usuario', 'descripcion'] as $campo) {
                $datos[$campo] = qbi_fuentes_texto($_POST, $campo);
            }
            $datos['habilitada'] = ($_POST['habilitada'] ?? '') === '1';
            $vista['error'] = qbi_fuentes_validar($datos);
            if (isset($_POST['habilitada']) && $_POST['habilitada'] !== '1') $vista['error'] = 'Estado de fuente no válido.';
            if ($vista['error'] === '') {
                try {
                    $guardado = qbi_fuentes_guardar($datos, $actual);
                    $_SESSION['fuente_guardada'] = $guardado;
                    qbi_redirigir('presentacion/administracion/detalle-fuente.php?id=' . $guardado);
                } catch (PDOException $error) {
                    if ((int) ($error->errorInfo[1] ?? 0) !== 1062) throw $error;
                    $vista['error'] = 'Ya existe una fuente con ese nombre en tu empresa.';
                }
            }
            http_response_code(422);
        }
        $vista['datos'] = $datos;
        $vista['id'] = $id;
        return $vista;
    } catch (Throwable $error) {
        qbi_registrar_error_bd($error);
        qbi_pagina_error(503, 'Servicio no disponible', 'No se pudo consultar o guardar la fuente. Inténtalo nuevamente.', 'presentacion/administracion/fuentes.php');
    }
}
