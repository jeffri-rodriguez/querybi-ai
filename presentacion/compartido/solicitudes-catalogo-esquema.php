<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once dirname(__DIR__, 2) . '/logica-negocio/catalogo-esquema.php';

function qbi_catalogo_datos(string $tipo, ?array $registro): array
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $datos = [];
        foreach (['nombre', 'descripcion', 'tabla_id', 'tipo', 'cardinalidad'] as $campo) {
            $datos[$campo] = qbi_fuentes_texto($_POST, $campo);
        }
        foreach (['permite_nulos', 'es_clave_primaria'] as $campo) {
            $datos[$campo] = ($_POST[$campo] ?? null) === '1';
        }
        foreach (['referencias', 'foraneas'] as $campo) {
            $datos[$campo] = is_array($_POST[$campo] ?? null) ? $_POST[$campo] : [];
        }
        return $datos;
    }

    if ($tipo === 'relacion' && $registro !== null) {
        $registro['referencias'] = array_column($registro['partes'], 'referencia_id');
        $registro['foraneas'] = array_column($registro['partes'], 'foranea_id');
    }
    return ($registro ?? []) + [
        'nombre' => '', 'descripcion' => '', 'tabla_id' => '', 'tipo' => '',
        'permite_nulos' => false, 'es_clave_primaria' => false, 'cardinalidad' => '1:N',
        'referencias' => [''], 'foraneas' => ['']
    ];
}

function qbi_catalogo_preparar(): array
{
    qbi_requerir(['administrador']);
    $metodo = $_SERVER['REQUEST_METHOD'];
    $volver = 'presentacion/administracion/esquema.php';
    if ($metodo !== 'GET' && $metodo !== 'POST') {
        header('Allow: GET, POST');
        qbi_pagina_error(405, 'Método no permitido', 'Abre el catálogo desde el esquema de la fuente.', $volver);
    }
    $fuenteId = qbi_catalogo_id($_GET['fuente'] ?? null);
    $tipo = qbi_fuentes_texto($_GET, 'tipo');
    $id = qbi_catalogo_id($_GET['id'] ?? null);
    if ($fuenteId === null || !in_array($tipo, ['tabla', 'campo', 'relacion'], true)
        || (array_key_exists('id', $_GET) && $id === null)) {
        qbi_pagina_error(400, 'Solicitud no válida', 'Selecciona un registro del esquema.', $volver);
    }
    $volver .= '?fuente=' . $fuenteId;
    if ($metodo === 'POST' && !qbi_token_valido($_POST['token'] ?? null)) {
        qbi_pagina_error(403, 'Solicitud no válida', 'Vuelve a abrir el formulario del catálogo.', $volver);
    }

    try {
        $fuente = qbi_fuentes_buscar($fuenteId);
        if ($fuente === null) {
            throw new DomainException('No hay una fuente accesible con ese identificador.', 404);
        }
        if (!$fuente['habilitada']) {
            throw new DomainException('Habilita la fuente para modificar su catálogo.', 409);
        }
        $esquema = qbi_esquema_leer($fuenteId);
        $campos = qbi_catalogo_campos($esquema);
        $registro = qbi_catalogo_registro($tipo, $id, $esquema, $campos);
        if ($metodo === 'GET' && (($tipo === 'campo' && !$esquema['tablas'])
            || ($tipo === 'relacion' && count($campos) < 2))) {
            throw new DomainException('Registra primero las tablas y los campos necesarios en la fuente.', 409);
        }
        $datos = qbi_catalogo_datos($tipo, $registro);
        $mensaje = '';
        if ($metodo === 'POST') {
            try {
                qbi_catalogo_guardar($fuenteId, $tipo, $id, qbi_fuentes_texto($_POST, 'revision'), $datos);
                $_SESSION['catalogo_esquema_guardado'] = $fuenteId;
                qbi_redirigir($volver);
            } catch (DomainException $error) {
                if ($error->getCode() !== 422) {
                    throw $error;
                }
                http_response_code(422);
                $mensaje = $error->getMessage();
            }
        }
        return [
            'fuente' => $fuente, 'tipo' => $tipo, 'id' => $id, 'registro' => $registro, 'datos' => $datos,
            'tablas' => $esquema['tablas'], 'error' => $mensaje,
            'revision' => qbi_esquema_revision($fuente, $esquema)
        ];
    } catch (DomainException $error) {
        qbi_pagina_error($error->getCode(), 'Catálogo no disponible', $error->getMessage(), $volver);
    } catch (Throwable $error) {
        qbi_registrar_error_bd($error);
        qbi_pagina_error(503, 'Servicio no disponible', 'No se pudo cargar o guardar el catálogo.', $volver);
    }
}
