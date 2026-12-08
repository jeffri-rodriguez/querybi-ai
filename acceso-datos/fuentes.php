<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/base-datos.php';

function qbi_datos_fuentes_lista(string $empresa, string $buscar = '', string $estado = 'todos'): array
{
    $sql = 'SELECT id, nombre_conexion AS nombre, motor, nombre_bd AS base, habilitada
            FROM fuentes_datos WHERE empresa_id = :empresa';
    $parametros = ['empresa' => $empresa];
    if ($buscar !== '') {
        $texto = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $buscar) . '%';
        $sql .= " AND (nombre_conexion LIKE :b1 ESCAPE '!'
                   OR host LIKE :b2 ESCAPE '!' OR nombre_bd LIKE :b3 ESCAPE '!')";
        $parametros += ['b1' => $texto, 'b2' => $texto, 'b3' => $texto];
    }
    if ($estado !== 'todos') {
        $sql .= ' AND habilitada = :habilitada';
        $parametros['habilitada'] = $estado === 'habilitadas' ? 1 : 0;
    }
    $consulta = qbi_bd()->prepare($sql . ' ORDER BY nombre_conexion, id');
    $consulta->execute($parametros);
    return $consulta->fetchAll();
}

function qbi_datos_fuentes_buscar(string $empresa, int $id, bool $bloquear = false): ?array
{
    $consulta = qbi_bd()->prepare(
        'SELECT id, nombre_conexion AS nombre, motor, host AS servidor, puerto,
                nombre_bd AS base, usuario_db AS usuario, descripcion, habilitada,
                referencia_credencial, creacion, actualizacion
         FROM fuentes_datos WHERE id = :id AND empresa_id = :empresa'
         . ($bloquear ? ' FOR UPDATE' : '')
    );
    $consulta->execute(['id' => $id, 'empresa' => $empresa]);
    $fuente = $consulta->fetch();
    return $fuente ?: null;
}

function qbi_datos_fuentes_contexto(string $empresa): array
{
    $consulta = qbi_bd()->prepare(
        'SELECT id, nombre_conexion, habilitada FROM fuentes_datos
         WHERE empresa_id = :empresa ORDER BY nombre_conexion, id'
    );
    $consulta->execute(['empresa' => $empresa]);
    return $consulta->fetchAll();
}

function qbi_datos_fuentes_guardar(array $parametros, ?int $id, ?string $referencia): int
{
    if ($id === null) {
        $sql = 'INSERT INTO fuentes_datos
                (empresa_id,nombre_conexion,motor,host,puerto,nombre_bd,usuario_db,descripcion,habilitada)
                VALUES (:empresa,:nombre,:motor,:servidor,:puerto,:base,:usuario,:descripcion,:habilitada)';
    } else {
        $parametros += ['id' => $id, 'referencia' => $referencia];
        $sql = 'UPDATE fuentes_datos SET nombre_conexion=:nombre,motor=:motor,host=:servidor,
                puerto=:puerto,nombre_bd=:base,usuario_db=:usuario,descripcion=:descripcion,
                habilitada=:habilitada,referencia_credencial=:referencia
                WHERE id=:id AND empresa_id=:empresa';
    }
    $consulta = qbi_bd()->prepare($sql);
    $consulta->execute($parametros);
    return $id === null ? (int) qbi_bd()->lastInsertId() : $id;
}

function qbi_datos_fuentes_total(string $empresa): int
{
    $consulta = qbi_bd()->prepare('SELECT COUNT(*) FROM fuentes_datos WHERE empresa_id=:empresa');
    $consulta->execute(['empresa' => $empresa]);
    return (int) $consulta->fetchColumn();
}

function qbi_datos_fuentes_tablas(string $empresa, int $id): array
{
    $consulta = qbi_bd()->prepare(
        'SELECT t.nombre_tabla, COUNT(c.id) AS campos FROM esquema_tablas t
         JOIN fuentes_datos f ON f.id=t.fuente_id
         LEFT JOIN esquema_columnas c ON c.tabla_id=t.id
         WHERE f.id=:id AND f.empresa_id=:empresa
         GROUP BY t.id,t.nombre_tabla ORDER BY t.nombre_tabla'
    );
    $consulta->execute(['id' => $id, 'empresa' => $empresa]);
    return $consulta->fetchAll();
}
