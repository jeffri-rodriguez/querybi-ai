<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/esquema.php';

function qbi_catalogo_campos(array $esquema): array
{
    $campos = [];
    foreach ($esquema['tablas'] as $tablaId => $tabla) {
        foreach ($tabla['columnas'] as $id => $campo) {
            $campos[$id] = $campo + ['tabla_id' => $tablaId, 'tabla' => $tabla['nombre']];
        }
    }
    return $campos;
}

function qbi_catalogo_registro(string $tipo, ?int $id, array $esquema, array $campos): ?array
{
    if ($id === null) {
        return null;
    }
    $registros = match ($tipo) {
        'tabla' => $esquema['tablas'],
        'campo' => $campos,
        'relacion' => $esquema['relaciones']
    };
    return $registros[$id] ?? throw new DomainException('El registro no está disponible en esta fuente.', 404);
}

function qbi_catalogo_id(mixed $valor): ?int
{
    if (!is_string($valor) && !is_int($valor)) {
        return null;
    }
    $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
    return $id === false ? null : $id;
}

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

function qbi_catalogo_guardar_tabla(PDO $bd, int $fuente, ?int $id, ?array $tabla, array $datos): void
{
    $parametros = ['fuente' => $fuente, 'nombre' => $datos['nombre'], 'descripcion' => $datos['descripcion']];
    if ($id === null) {
        $sql = 'INSERT INTO esquema_tablas (fuente_id,nombre_tabla,descripcion_tabla,habilitada)
                VALUES (:fuente,:nombre,:descripcion,0)';
    } else {
        $parametros += ['id' => $id, 'habilitada' => (int) ($tabla['habilitada'] && $tabla['nombre'] === $datos['nombre'])];
        $sql = 'UPDATE esquema_tablas SET nombre_tabla=:nombre,descripcion_tabla=:descripcion,habilitada=:habilitada
                WHERE fuente_id=:fuente AND id=:id';
    }
    $bd->prepare($sql)->execute($parametros);
}

function qbi_catalogo_guardar_campo(PDO $bd, int $fuente, ?int $id, ?array $campo, array $datos, array $tablas): void
{
    $tabla = $campo['tabla_id'] ?? qbi_catalogo_id($datos['tabla_id']);
    $largo = qbi_fuentes_largo($datos['tipo']);
    if ($tabla === null || !isset($tablas[$tabla])) {
        throw new DomainException('Selecciona una tabla de esta fuente.', 422);
    }
    if ($largo < 1 || $largo > 100 || preg_match('/[\x00-\x1F\x7F]/', $datos['tipo'])) {
        throw new DomainException('Escribe un tipo de dato válido de hasta 100 caracteres.', 422);
    }
    if ($datos['permite_nulos'] && $datos['es_clave_primaria']) {
        throw new DomainException('Un campo de clave primaria debe tener un valor.', 422);
    }
    $parametros = [
        'fuente' => $fuente, 'tabla' => $tabla, 'nombre' => $datos['nombre'], 'tipo' => $datos['tipo'],
        'nulos' => (int) $datos['permite_nulos'], 'primaria' => (int) $datos['es_clave_primaria'],
        'descripcion' => $datos['descripcion']
    ];
    if ($id === null) {
        $sql = 'INSERT INTO esquema_columnas
                (fuente_id,tabla_id,nombre_columna,tipo_dato,permite_nulos,es_clave_primaria,descripcion,habilitada)
                VALUES (:fuente,:tabla,:nombre,:tipo,:nulos,:primaria,:descripcion,0)';
    } else {
        $mismaIdentidad = $campo['nombre'] === $datos['nombre'] && $campo['tipo'] === $datos['tipo'];
        $parametros += ['id' => $id, 'habilitada' => (int) ($campo['habilitada'] && $mismaIdentidad)];
        $sql = 'UPDATE esquema_columnas SET nombre_columna=:nombre,tipo_dato=:tipo,permite_nulos=:nulos,
                    es_clave_primaria=:primaria,descripcion=:descripcion,habilitada=:habilitada
                WHERE fuente_id=:fuente AND tabla_id=:tabla AND id=:id';
    }
    $bd->prepare($sql)->execute($parametros);
}

function qbi_catalogo_pares(array $datos, array $campos): array
{
    $referencias = $datos['referencias'];
    $foraneas = $datos['foraneas'];
    if (!$referencias || !array_is_list($referencias) || !array_is_list($foraneas)
        || count($referencias) !== count($foraneas)) {
        throw new DomainException('Indica al menos un par completo de campos para la relación.', 422);
    }

    $pares = [];
    $vistasReferencia = [];
    $vistasForanea = [];
    $tablaReferencia = null;
    $tablaForanea = null;
    foreach ($referencias as $posicion => $valor) {
        $referencia = qbi_catalogo_id($valor);
        $foranea = qbi_catalogo_id($foraneas[$posicion]);
        if ($referencia === $foranea || !isset($campos[$referencia], $campos[$foranea])) {
            throw new DomainException('Cada par debe usar dos campos distintos de esta fuente.', 422);
        }
        $tablaReferencia ??= $campos[$referencia]['tabla_id'];
        $tablaForanea ??= $campos[$foranea]['tabla_id'];
        if ($campos[$referencia]['tabla_id'] !== $tablaReferencia || $campos[$foranea]['tabla_id'] !== $tablaForanea) {
            throw new DomainException('Los pares deben vincular las mismas tablas en el mismo sentido.', 422);
        }
        if (isset($vistasReferencia[$referencia]) || isset($vistasForanea[$foranea])) {
            throw new DomainException('Cada campo puede aparecer una vez por lado de la relación.', 422);
        }
        $vistasReferencia[$referencia] = $vistasForanea[$foranea] = true;
        $pares[] = ['referencia' => $referencia, 'foranea' => $foranea];
    }
    return $pares;
}

function qbi_catalogo_guardar_relacion(PDO $bd, int $fuente, ?array $relacion, array $datos, array $campos): void
{
    if (!in_array($datos['cardinalidad'], ['1:1', '1:N'], true)) {
        throw new DomainException('Selecciona una cardinalidad válida.', 422);
    }
    $pares = qbi_catalogo_pares($datos, $campos);
    if ($relacion !== null) {
        $bd->prepare('DELETE FROM esquema_relaciones WHERE fuente_id=:fuente AND nombre_restriccion=:nombre')
            ->execute(['fuente' => $fuente, 'nombre' => $relacion['nombre']]);
    }

    $insertar = $bd->prepare(
        'INSERT INTO esquema_relaciones (fuente_id,nombre_restriccion,posicion,columna_referenciada_id,
                    columna_foranea_id,cardinalidad,habilitada)
         VALUES (:fuente,:nombre,:posicion,:referencia,:foranea,:cardinalidad,0)'
    );
    foreach ($pares as $indice => $par) {
        $insertar->execute($par + [
            'fuente' => $fuente, 'nombre' => $datos['nombre'], 'posicion' => $indice + 1,
            'cardinalidad' => $datos['cardinalidad']
        ]);
    }

    $camposForaneos = array_merge(array_column($pares, 'foranea'), array_column($relacion['partes'] ?? [], 'foranea_id'));
    $actualizar = $bd->prepare(
        'UPDATE esquema_columnas c SET es_clave_foranea=EXISTS (
             SELECT 1 FROM esquema_relaciones r WHERE r.fuente_id=c.fuente_id AND r.columna_foranea_id=c.id
         ) WHERE c.fuente_id=:fuente AND c.id=:campo'
    );
    foreach (array_unique($camposForaneos) as $campo) {
        $actualizar->execute(['fuente' => $fuente, 'campo' => $campo]);
    }
}

function qbi_catalogo_guardar(int $fuenteId, string $tipo, ?int $id, string $revision, array $datos): void
{
    $largo = qbi_fuentes_largo($datos['nombre']);
    if ($largo < 1 || $largo > 64 || preg_match('/[\x00-\x1F\x7F]/', $datos['nombre'])) {
        throw new DomainException('Escribe un nombre válido de hasta 64 caracteres.', 422);
    }
    $descripcion = qbi_fuentes_largo($datos['descripcion']);
    if ($descripcion < 0 || $descripcion > 400) {
        throw new DomainException('La descripción admite hasta 400 caracteres.', 422);
    }

    $bd = qbi_bd();
    $bd->beginTransaction();
    try {
        $fuente = qbi_fuentes_buscar($fuenteId, true);
        if ($fuente === null) {
            throw new DomainException('No hay una fuente accesible con ese identificador.', 404);
        }
        if (!$fuente['habilitada']) {
            throw new DomainException('Habilita la fuente para modificar su catálogo.', 409);
        }
        $esquema = qbi_esquema_leer($fuenteId);
        if (!hash_equals(qbi_esquema_revision($fuente, $esquema), $revision)) {
            throw new DomainException('Otro cambio modificó este esquema. Vuelve a abrir el registro.', 409);
        }
        $campos = qbi_catalogo_campos($esquema);
        $registro = qbi_catalogo_registro($tipo, $id, $esquema, $campos);
        match ($tipo) {
            'tabla' => qbi_catalogo_guardar_tabla($bd, $fuenteId, $id, $registro, $datos),
            'campo' => qbi_catalogo_guardar_campo($bd, $fuenteId, $id, $registro, $datos, $esquema['tablas']),
            'relacion' => qbi_catalogo_guardar_relacion($bd, $fuenteId, $registro, $datos, $campos)
        };
        $bd->commit();
    } catch (Throwable $error) {
        if ($bd->inTransaction()) {
            $bd->rollBack();
        }
        if ($error instanceof PDOException && (int) ($error->errorInfo[1] ?? 0) === 1062) {
            throw new DomainException('Ya existe un registro con ese nombre en el mismo catálogo.', 422);
        }
        throw $error;
    }
}

function qbi_catalogo_preparar(): array
{
    qbi_requerir(['administrador']);
    $metodo = $_SERVER['REQUEST_METHOD'];
    $volver = 'servidor/administracion/esquema.php';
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
