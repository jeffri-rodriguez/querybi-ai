<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/consultas.php';

const QBI_REPORTES_PERMISO = 'h.empresa_id = :empresa AND h.usuario_id = :usuario';

function qbi_datos_reportes_listar(array $parametros): array
{
    $consulta = qbi_bd()->prepare(
        'SELECT r.id, r.titulo, r.creacion, f.nombre_conexion AS fuente
         FROM reportes r JOIN historial_consultas h ON h.id = r.consulta_id
         JOIN fuentes_datos f ON f.id = h.fuente_id AND f.empresa_id = h.empresa_id
         WHERE ' . QBI_REPORTES_PERMISO . ' ORDER BY r.creacion DESC, r.id DESC'
    );
    $consulta->execute($parametros);
    return $consulta->fetchAll();
}

function qbi_datos_reportes_abrir(int $id, array $parametros): ?array
{
    $consulta = qbi_bd()->prepare(
        'SELECT r.id, r.consulta_id, r.titulo, r.descripcion, r.creacion,
                h.estado_validacion, f.nombre_conexion AS fuente, d.columnas, d.filas, d.truncado
         FROM reportes r JOIN historial_consultas h ON h.id = r.consulta_id
         JOIN fuentes_datos f ON f.id = h.fuente_id AND f.empresa_id = h.empresa_id
         JOIN resultados_consulta d ON d.consulta_id = h.id
         WHERE r.id = :id AND ' . QBI_REPORTES_PERMISO
    );
    $consulta->execute(['id' => $id] + $parametros);
    $fila = $consulta->fetch();
    return $fila ? qbi_datos_resultados_decodificar($fila) : null;
}

function qbi_datos_reportes_editar(int $id, string $titulo, string $descripcion, array $parametros): int
{
    $consulta = qbi_bd()->prepare(
        'UPDATE reportes r JOIN historial_consultas h ON h.id = r.consulta_id
         SET r.titulo = :titulo, r.descripcion = :descripcion
         WHERE r.id = :id AND ' . QBI_REPORTES_PERMISO
    );
    $consulta->execute(['id' => $id, 'titulo' => $titulo, 'descripcion' => $descripcion === '' ? null : $descripcion]
        + $parametros);
    return $consulta->rowCount();
}

function qbi_datos_reportes_eliminar(int $id, array $parametros): int
{
    $consulta = qbi_bd()->prepare(
        'DELETE r FROM reportes r JOIN historial_consultas h ON h.id = r.consulta_id
         WHERE r.id = :id AND ' . QBI_REPORTES_PERMISO
    );
    $consulta->execute(['id' => $id] + $parametros);
    return $consulta->rowCount();
}

function qbi_datos_reportes_origen(int $id, array $parametros): ?array
{
    $consulta = qbi_bd()->prepare(
        'SELECT h.pregunta_usuario, h.tipo, h.ejemplo_clave, h.estado, h.estado_validacion
         FROM historial_consultas h WHERE h.id = :id AND ' . QBI_REPORTES_PERMISO . ' FOR UPDATE'
    );
    $consulta->execute(['id' => $id] + $parametros);
    return $consulta->fetch() ?: null;
}

function qbi_datos_reportes_buscar_por_consulta(int $id): ?int
{
    $consulta = qbi_bd()->prepare('SELECT id FROM reportes WHERE consulta_id = :id');
    $consulta->execute(['id' => $id]);
    $reporte = $consulta->fetchColumn();
    return $reporte === false ? null : (int) $reporte;
}

function qbi_datos_reportes_crear(int $id, string $titulo): int
{
    $bd = qbi_bd();
    $consulta = $bd->prepare('INSERT INTO reportes (consulta_id, titulo) VALUES (:id, :titulo)');
    $consulta->execute(['id' => $id, 'titulo' => $titulo]);
    return (int) $bd->lastInsertId();
}
