<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/base-datos.php';

function qbi_datos_cuenta(string $valor, bool $porId = false): ?array
{
    // La columna se elige en el servidor; el valor siempre es un parametro.
    $condicion = $porId ? 'u.id = :valor' : 'u.email = :valor';
    $consulta = qbi_bd()->prepare(
        'SELECT u.id, u.empresa_id, u.nombre, u.email, u.password, u.rol, u.activo,
                e.nombre_empresa, e.estado AS empresa_estado
         FROM usuarios u
         LEFT JOIN empresas e ON e.id = u.empresa_id
         WHERE ' . $condicion . ' LIMIT 1'
    );
    $consulta->execute(['valor' => $valor]);
    return $consulta->fetch() ?: null;
}
