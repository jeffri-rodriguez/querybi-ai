<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/fuentes.php';
require_once dirname(__DIR__) . '/acceso-datos/esquema.php';

function qbi_esquema_leer(int $fuenteId): array
{
    return qbi_datos_esquema_leer($fuenteId, qbi_usuario()['empresa_id']);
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
    qbi_datos_transaccion(static function () use ($id, $revision, $seleccion): void {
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
        qbi_datos_esquema_permisos($id, $cambios);
    });
}
