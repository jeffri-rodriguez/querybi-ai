<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/base-datos.php';

function qbi_datos_esquema_leer(int $fuenteId, string $empresa): array
{
    $parametros = ['fuente' => $fuenteId, 'empresa' => $empresa];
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

function qbi_datos_esquema_permisos(int $fuenteId, array $cambios): void
{
    foreach (['tablas', 'columnas', 'relaciones'] as $grupo) {
        if (!$cambios[$grupo]) {
            continue;
        }
        $consulta = qbi_bd()->prepare(
            "UPDATE esquema_$grupo SET habilitada = :habilitada WHERE fuente_id = :fuente AND id = :id"
        );
        foreach ($cambios[$grupo] as $permisoId => $habilitada) {
            $consulta->execute(['habilitada' => (int) $habilitada, 'fuente' => $fuenteId, 'id' => $permisoId]);
        }
    }
}
