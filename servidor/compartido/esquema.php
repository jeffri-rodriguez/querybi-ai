<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/fuentes.php';

function qbi_esquema_leer(int $fuenteId): array
{
    $parametros = ['fuente' => $fuenteId, 'empresa' => qbi_usuario()['empresa_id']];
    $consulta = qbi_bd()->prepare(
        'SELECT t.id AS tabla_id, t.nombre_tabla, t.descripcion_tabla, t.habilitada AS tabla_habilitada,
                c.id AS columna_id, c.nombre_columna, c.tipo_dato, c.descripcion, c.habilitada AS columna_habilitada,
                c.permite_nulos, c.es_clave_primaria
         FROM fuentes_datos f JOIN esquema_tablas t ON t.fuente_id = f.id
         LEFT JOIN esquema_columnas c ON c.fuente_id = f.id AND c.tabla_id = t.id
         WHERE f.id = :fuente AND f.empresa_id = :empresa
         ORDER BY t.nombre_tabla, t.id, c.id'
    );
    $consulta->execute($parametros);
    $tablas = [];
    foreach ($consulta as $fila) {
        $tablaId = (int) $fila['tabla_id'];
        $tablas[$tablaId] ??= [
            'nombre' => $fila['nombre_tabla'],
            'descripcion' => $fila['descripcion_tabla'] ?? '',
            'habilitada' => (bool) $fila['tabla_habilitada'],
            'columnas' => []
        ];
        if ($fila['columna_id'] !== null) {
            $tablas[$tablaId]['columnas'][(int) $fila['columna_id']] = [
                'nombre' => $fila['nombre_columna'],
                'tipo' => $fila['tipo_dato'],
                'descripcion' => $fila['descripcion'] ?? '',
                'permite_nulos' => (bool) $fila['permite_nulos'],
                'es_clave_primaria' => (bool) $fila['es_clave_primaria'],
                'habilitada' => (bool) $fila['columna_habilitada']
            ];
        }
    }

    $consulta = qbi_bd()->prepare(
        'SELECT r.id, r.nombre_restriccion, r.posicion, r.cardinalidad, r.habilitada,
                cr.id AS referencia_id, tr.nombre_tabla AS tabla_referencia, cr.nombre_columna AS columna_referencia,
                cf.id AS foranea_id, tf.nombre_tabla AS tabla_foranea, cf.nombre_columna AS columna_foranea
         FROM fuentes_datos f JOIN esquema_relaciones r ON r.fuente_id = f.id
         JOIN esquema_columnas cr ON cr.fuente_id = f.id AND cr.id = r.columna_referenciada_id
         JOIN esquema_columnas cf ON cf.fuente_id = f.id AND cf.id = r.columna_foranea_id
         JOIN esquema_tablas tr ON tr.fuente_id = f.id AND tr.id = cr.tabla_id
         JOIN esquema_tablas tf ON tf.fuente_id = f.id AND tf.id = cf.tabla_id
         WHERE f.id = :fuente AND f.empresa_id = :empresa
         ORDER BY r.nombre_restriccion, r.posicion, r.id'
    );
    $consulta->execute($parametros);
    $relaciones = [];
    $grupos = [];
    foreach ($consulta as $fila) {
        $nombre = $fila['nombre_restriccion'];
        $grupos[$nombre] ??= (int) $fila['id'];
        $id = $grupos[$nombre];
        $relaciones[$id] ??= [
            'nombre' => $nombre, 'cardinalidad' => $fila['cardinalidad'],
            'habilitada' => true, 'partes' => []
        ];
        $habilitada = (bool) $fila['habilitada'];
        $relaciones[$id]['habilitada'] = $relaciones[$id]['habilitada'] && $habilitada;
        $relaciones[$id]['partes'][(int) $fila['id']] = [
            'referencia_id' => (int) $fila['referencia_id'],
            'referencia' => $fila['tabla_referencia'] . '.' . $fila['columna_referencia'],
            'foranea_id' => (int) $fila['foranea_id'],
            'foranea' => $fila['tabla_foranea'] . '.' . $fila['columna_foranea'],
            'habilitada' => $habilitada
        ];
    }
    return ['tablas' => $tablas, 'relaciones' => $relaciones];
}

function qbi_esquema_autorizado(array $esquema, bool $fuenteHabilitada): array
{
    $permitido = ['tablas' => [], 'columnas' => [], 'relaciones' => []];
    if (!$fuenteHabilitada) {
        return $permitido;
    }
    foreach ($esquema['tablas'] as $tablaId => $tabla) {
        if ($tabla['habilitada']) {
            $permitido['tablas'][$tablaId] = true;
            foreach ($tabla['columnas'] as $columnaId => $columna) {
                if ($columna['habilitada']) {
                    $permitido['columnas'][$columnaId] = true;
                }
            }
        }
    }
    foreach ($esquema['relaciones'] as $relacionId => $relacion) {
        $completa = $relacion['habilitada'];
        foreach ($relacion['partes'] as $parte) {
            $completa = $completa && isset(
                $permitido['columnas'][$parte['referencia_id']],
                $permitido['columnas'][$parte['foranea_id']]
            );
        }
        if ($completa) {
            $permitido['relaciones'][$relacionId] = true;
        }
    }
    return $permitido;
}

function qbi_esquema_revision(array $fuente, array $esquema): string
{
    return hash('sha256', serialize([$fuente, $esquema]));
}

function qbi_esquema_seleccion(array $esquema, string $json): array
{
    $actuales = ['tablas' => [], 'columnas' => [], 'relaciones' => []];
    foreach ($esquema['tablas'] as $id => $tabla) {
        $actuales['tablas'][$id] = $tabla['habilitada'];
        foreach ($tabla['columnas'] as $columnaId => $columna) {
            $actuales['columnas'][$columnaId] = $columna['habilitada'];
        }
    }
    foreach ($esquema['relaciones'] as $id => $relacion) {
        $actuales['relaciones'][$id] = $relacion['partes'];
    }

    $entrada = json_decode($json, false, 4);
    if (!($entrada instanceof stdClass) || count(get_object_vars($entrada)) !== count($actuales)) {
        throw new DomainException('La selección está incompleta. Vuelve a marcar los permisos.', 422);
    }

    $cambios = [];
    foreach ($actuales as $grupo => $registros) {
        $ids = $entrada->{$grupo} ?? null;
        if (!is_array($ids)) {
            throw new DomainException('La selección está incompleta. Vuelve a marcar los permisos.', 422);
        }
        $seleccionados = [];
        foreach ($ids as $id) {
            if (!is_int($id) || !array_key_exists($id, $registros) || isset($seleccionados[$id])) {
                throw new DomainException('La selección contiene un permiso inválido para esta fuente.', 422);
            }
            $seleccionados[$id] = true;
        }
        $cambios[$grupo] = [];
        foreach ($registros as $id => $actual) {
            $habilitar = isset($seleccionados[$id]);
            if ($grupo === 'relaciones') {
                foreach ($actual as $parteId => $parte) {
                    if ($parte['habilitada'] !== $habilitar) {
                        $cambios[$grupo][$parteId] = $habilitar;
                    }
                }
            } elseif ($actual !== $habilitar) {
                $cambios[$grupo][$id] = $habilitar;
            }
        }
    }
    return $cambios;
}

function qbi_esquema_guardar(int $id, string $revision, string $seleccion): void
{
    $bd = qbi_bd();
    $bd->beginTransaction();
    try {
        // El mismo registro se bloquea al editar o deshabilitar una fuente.
        $fuente = qbi_fuentes_buscar($id, true);
        if ($fuente === null) {
            throw new DomainException('No hay una fuente accesible con ese identificador.', 404);
        }
        if (!$fuente['habilitada']) {
            throw new DomainException('La fuente está deshabilitada. Actívala para editar sus permisos.', 409);
        }
        $esquema = qbi_esquema_leer($id);
        if (!$esquema['tablas'] || !hash_equals(qbi_esquema_revision($fuente, $esquema), $revision)) {
            throw new DomainException('El esquema cambió desde que abriste el formulario. Revisa la selección actual.', 409);
        }

        $cambios = qbi_esquema_seleccion($esquema, $seleccion);
        foreach ($cambios as $grupo => $permisos) {
            if (!$permisos) {
                continue;
            }
            // El grupo proviene de las tres claves fijas de qbi_esquema_seleccion.
            $consulta = $bd->prepare(
                "UPDATE esquema_$grupo SET habilitada = :habilitada WHERE fuente_id = :fuente AND id = :id"
            );
            foreach ($permisos as $permisoId => $habilitada) {
                $consulta->execute(['habilitada' => (int) $habilitada, 'fuente' => $id, 'id' => $permisoId]);
            }
        }
        $bd->commit();
    } catch (Throwable $error) {
        if ($bd->inTransaction()) {
            $bd->rollBack();
        }
        throw $error;
    }
}

function qbi_esquema_preparar(): array
{
    qbi_requerir(['administrador']);
    $ruta = 'servidor/administracion/esquema.php';
    $destino = 'servidor/administracion/fuentes.php';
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
