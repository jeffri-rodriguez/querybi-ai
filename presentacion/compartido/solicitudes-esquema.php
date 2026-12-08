<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once dirname(__DIR__, 2) . '/logica-negocio/esquema.php';

function qbi_esquema_preparar(): array
{
    qbi_requerir(['administrador']);
    $ruta = 'presentacion/administracion/esquema.php';
    $destino = 'presentacion/administracion/fuentes.php';
    $metodo = $_SERVER['REQUEST_METHOD'];
    if ($metodo !== 'GET' && $metodo !== 'POST') {
        header('Allow: GET, POST');
        qbi_pagina_error(405, 'Método no permitido', 'Abre el editor de esquema desde el catálogo.', $destino);
    }
    if ($metodo === 'POST' && !qbi_token_valido($_POST['token'] ?? null)) {
        qbi_pagina_error(403, 'Solicitud no válida', 'Vuelve a abrir el editor para guardar los permisos.', $ruta);
    }

    $fuentes = qbi_fuentes_contexto();
    $id = null;
    if ($metodo === 'POST' || array_key_exists('fuente', $_GET)) {
        $id = filter_var(qbi_fuentes_texto($_GET, 'fuente'), FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
        if ($id === false) {
            qbi_pagina_error(400, 'Identificador no válido', 'Selecciona una fuente del catálogo.', $ruta);
        }
    } elseif ($fuentes) {
        $id = (int) $fuentes[0]['id'];
    }
    $vista = ['fuentes' => $fuentes, 'fuente' => null, 'error' => '', 'guardado' => false, 'catalogo_guardado' => false];
    if ($id === null) {
        return $vista;
    }

    try {
        if ($metodo === 'POST') {
            try {
                qbi_esquema_guardar($id, qbi_fuentes_texto($_POST, 'revision'), qbi_fuentes_texto($_POST, 'seleccion'));
                $_SESSION['esquema_guardado'] = $id;
                qbi_redirigir($ruta . '?fuente=' . $id);
            } catch (DomainException $error) {
                if ($error->getCode() === 404) {
                    qbi_pagina_error(404, 'Fuente no disponible', $error->getMessage(), $ruta);
                }
                http_response_code($error->getCode());
                $vista['error'] = $error->getMessage();
            }
        }
        $fuente = qbi_fuentes_buscar($id);
        if ($fuente === null) {
            qbi_pagina_error(404, 'Fuente no disponible', 'No hay una fuente accesible con ese identificador.', $ruta);
        }
        $esquema = qbi_esquema_leer($id);
        $vista['fuente'] = $fuente;
        $vista['guardado'] = ($_SESSION['esquema_guardado'] ?? null) === $id;
        if ($vista['guardado']) {
            unset($_SESSION['esquema_guardado']);
        }
        $vista['catalogo_guardado'] = ($_SESSION['catalogo_esquema_guardado'] ?? null) === $id;
        if ($vista['catalogo_guardado']) {
            unset($_SESSION['catalogo_esquema_guardado']);
        }
        return $vista + [
            'esquema' => $esquema,
            'autorizado' => qbi_esquema_autorizado($esquema, (bool) $fuente['habilitada']),
            'revision' => qbi_esquema_revision($fuente, $esquema)
        ];
    } catch (Throwable $error) {
        qbi_registrar_error_bd($error);
        qbi_pagina_error(503, 'Servicio no disponible', 'No se pudo cargar o guardar el esquema.', $destino);
    }
}
