<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/base-datos.php';

function qbi_datos_catalogo_tabla(array $parametros, ?int $id, bool $habilitada): void
{
    if ($id === null) {
        $sql = 'INSERT INTO esquema_tablas (fuente_id,nombre_tabla,descripcion_tabla,habilitada)
                VALUES (:fuente,:nombre,:descripcion,0)';
    } else {
        $parametros += ['id' => $id, 'habilitada' => (int) $habilitada];
        $sql = 'UPDATE esquema_tablas SET nombre_tabla=:nombre,descripcion_tabla=:descripcion,habilitada=:habilitada
                WHERE fuente_id=:fuente AND id=:id';
    }
    qbi_bd()->prepare($sql)->execute($parametros);
}

function qbi_datos_catalogo_campo(array $parametros, ?int $id, bool $habilitada): void
{
    if ($id === null) {
        $sql = 'INSERT INTO esquema_columnas
                (fuente_id,tabla_id,nombre_columna,tipo_dato,permite_nulos,es_clave_primaria,descripcion,habilitada)
                VALUES (:fuente,:tabla,:nombre,:tipo,:nulos,:primaria,:descripcion,0)';
    } else {
        $parametros += ['id' => $id, 'habilitada' => (int) $habilitada];
        $sql = 'UPDATE esquema_columnas SET nombre_columna=:nombre,tipo_dato=:tipo,permite_nulos=:nulos,
                    es_clave_primaria=:primaria,descripcion=:descripcion,habilitada=:habilitada
                WHERE fuente_id=:fuente AND tabla_id=:tabla AND id=:id';
    }
    qbi_bd()->prepare($sql)->execute($parametros);
}

function qbi_datos_catalogo_relacion(int $fuente, ?array $relacion, array $datos, array $pares): void
{
    if ($relacion !== null) {
        qbi_bd()->prepare('DELETE FROM esquema_relaciones WHERE fuente_id=:fuente AND nombre_restriccion=:nombre')
            ->execute(['fuente' => $fuente, 'nombre' => $relacion['nombre']]);
    }

    $insertar = qbi_bd()->prepare(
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
    $actualizar = qbi_bd()->prepare(
        'UPDATE esquema_columnas c SET es_clave_foranea=EXISTS (
             SELECT 1 FROM esquema_relaciones r WHERE r.fuente_id=c.fuente_id AND r.columna_foranea_id=c.id
         ) WHERE c.fuente_id=:fuente AND c.id=:campo'
    );
    foreach (array_unique($camposForaneos) as $campo) {
        $actualizar->execute(['fuente' => $fuente, 'campo' => $campo]);
    }
}
