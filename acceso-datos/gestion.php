<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/base-datos.php';

function qbi_datos_gestion_registros(?string $empresa, string $tipo, ?int $id, string $buscar, string $estado): array
{
    $parametros = [];
    $condiciones = [];
    if ($tipo === 'empresas') {
        $sql = 'SELECT id, nombre_empresa AS nombre, correo_contacto AS correo, ruc,
                       estado = \'Activo\' AS activo FROM empresas';
        $nombre = 'nombre_empresa';
        $correo = 'correo_contacto';
        $activo = "(estado = 'Activo')";
        $columnaId = 'id';
    } else {
        $sql = 'SELECT u.id, u.nombre, u.email AS correo, u.activo, u.empresa_id,
                       e.nombre_empresa AS empresa, e.estado AS estado_empresa
                FROM usuarios u JOIN empresas e ON e.id = u.empresa_id';
        $nombre = 'u.nombre';
        $correo = 'u.email';
        $activo = 'u.activo';
        $columnaId = 'u.id';
        $condiciones[] = 'u.rol = :rol';
        $parametros['rol'] = $tipo === 'usuarios' ? 'usuario' : 'administrador';
        if ($tipo === 'usuarios') {
            $condiciones[] = 'u.empresa_id = :empresa';
            $parametros['empresa'] = $empresa;
        }
    }

    if ($id !== null) {
        $condiciones[] = "$columnaId = :id";
        $parametros['id'] = $id;
    }
    if ($buscar !== '') {
        $texto = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $buscar) . '%';
        $filtro = "$nombre LIKE :b1 ESCAPE '!' OR $correo LIKE :b2 ESCAPE '!'";
        $parametros += ['b1' => $texto, 'b2' => $texto];
        if ($tipo === 'empresas') {
            $filtro .= " OR ruc LIKE :b3 ESCAPE '!'";
            $parametros['b3'] = $texto;
        }
        $condiciones[] = '(' . $filtro . ')';
    }
    if ($estado !== 'todos') {
        $condiciones[] = "$activo = :activo";
        $parametros['activo'] = $estado === 'activos' ? 1 : 0;
    }
    if ($condiciones) {
        $sql .= ' WHERE ' . implode(' AND ', $condiciones);
    }

    $consulta = qbi_bd()->prepare($sql . " ORDER BY $nombre, $columnaId");
    $consulta->execute($parametros);
    return $consulta->fetchAll();
}

function qbi_datos_gestion_estado_empresa(int $id): string|false
{
    $consulta = qbi_bd()->prepare('SELECT estado FROM empresas WHERE id = :id FOR UPDATE');
    $consulta->execute(['id' => $id]);
    return $consulta->fetchColumn();
}

function qbi_datos_gestion_empresa_tiene_administradores(int $id): bool
{
    $consulta = qbi_bd()->prepare("SELECT id FROM usuarios
        WHERE empresa_id = :empresa AND rol = 'administrador' AND activo = 1 LIMIT 1 FOR UPDATE");
    $consulta->execute(['empresa' => $id]);
    return $consulta->fetchColumn() !== false;
}

function qbi_datos_gestion_guardar_empresa(array $parametros, ?int $id): int
{
    $bd = qbi_bd();
    if ($id === null) {
        $consulta = $bd->prepare('INSERT INTO empresas (nombre_empresa, correo_contacto, ruc, estado)
                                  VALUES (:nombre, :correo, :ruc, :estado)');
        $consulta->execute($parametros);
        return (int) $bd->lastInsertId();
    }
    $consulta = $bd->prepare('UPDATE empresas SET nombre_empresa = :nombre, correo_contacto = :correo,
                             ruc = :ruc, estado = :estado WHERE id = :id');
    $consulta->execute($parametros + ['id' => $id]);
    return $id;
}

function qbi_datos_gestion_administrador_activo(string $actor, int $empresa): bool
{
    $consulta = qbi_bd()->prepare("SELECT id FROM usuarios WHERE id = :actor AND empresa_id = :empresa
                                  AND rol = 'administrador' AND activo = 1 FOR UPDATE");
    $consulta->execute(['actor' => $actor, 'empresa' => $empresa]);
    return $consulta->fetchColumn() !== false;
}

function qbi_datos_gestion_cuenta_disponible(int $id, int $empresa, string $rol): bool
{
    $consulta = qbi_bd()->prepare('SELECT id FROM usuarios
        WHERE id = :id AND empresa_id = :empresa AND rol = :rol FOR UPDATE');
    $consulta->execute(['id' => $id, 'empresa' => $empresa, 'rol' => $rol]);
    return $consulta->fetchColumn() !== false;
}

function qbi_datos_gestion_guardar_cuenta(array $parametros, ?int $id, ?string $hash): int
{
    $bd = qbi_bd();
    if ($id === null) {
        $consulta = $bd->prepare('INSERT INTO usuarios (nombre, email, activo, empresa_id, rol, password)
                                  VALUES (:nombre, :correo, :activo, :empresa, :rol, :hash)');
        $consulta->execute($parametros + ['hash' => $hash]);
        return (int) $bd->lastInsertId();
    }
    $consulta = $bd->prepare('UPDATE usuarios SET nombre = :nombre, email = :correo, activo = :activo
                              WHERE id = :id AND empresa_id = :empresa AND rol = :rol');
    $consulta->execute($parametros + ['id' => $id]);
    return $id;
}

function qbi_datos_gestion_indicadores(): array
{
    return qbi_bd()->query(
        "SELECT (SELECT COUNT(*) FROM empresas) AS empresas,
                (SELECT COUNT(*) FROM empresas WHERE estado = 'Activo') AS empresas_activas,
                (SELECT COUNT(*) FROM usuarios WHERE rol = 'administrador') AS administradores"
    )->fetch();
}
