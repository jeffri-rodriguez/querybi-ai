<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/esquema.php';
require_once dirname(__DIR__) . '/acceso-datos/catalogo-esquema.php';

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

function qbi_catalogo_guardar_tabla(int $fuente, ?int $id, ?array $tabla, array $datos): void
{
    $parametros = ['fuente' => $fuente, 'nombre' => $datos['nombre'], 'descripcion' => $datos['descripcion']];
    $habilitada = $tabla !== null && $tabla['habilitada'] && $tabla['nombre'] === $datos['nombre'];
    qbi_datos_catalogo_tabla($parametros, $id, $habilitada);
}

function qbi_catalogo_guardar_campo(int $fuente, ?int $id, ?array $campo, array $datos, array $tablas): void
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
    $habilitada = $campo !== null && $campo['habilitada'] && $campo['nombre'] === $datos['nombre'] && $campo['tipo'] === $datos['tipo'];
    qbi_datos_catalogo_campo($parametros, $id, $habilitada);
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

function qbi_catalogo_guardar_relacion(int $fuente, ?array $relacion, array $datos, array $campos): void
{
    if (!in_array($datos['cardinalidad'], ['1:1', '1:N'], true)) {
        throw new DomainException('Selecciona una cardinalidad válida.', 422);
    }
    $pares = qbi_catalogo_pares($datos, $campos);
    qbi_datos_catalogo_relacion($fuente, $relacion, $datos, $pares);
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

    try {
        qbi_datos_transaccion(static function () use ($fuenteId, $tipo, $id, $revision, $datos): void {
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
                'tabla' => qbi_catalogo_guardar_tabla($fuenteId, $id, $registro, $datos),
                'campo' => qbi_catalogo_guardar_campo($fuenteId, $id, $registro, $datos, $esquema['tablas']),
                'relacion' => qbi_catalogo_guardar_relacion($fuenteId, $registro, $datos, $campos)
            };
        });
    } catch (Throwable $error) {
        if ($error instanceof PDOException && (int) ($error->errorInfo[1] ?? 0) === 1062) {
            throw new DomainException('Ya existe un registro con ese nombre en el mismo catálogo.', 422);
        }
        throw $error;
    }
}
