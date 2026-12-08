<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/base-datos.php';

function qbi_datos_consultas_guardar(array $parametros): ?int
{
    $finalizacion = $parametros['estado'] === 'Pendiente' ? 'NULL' : 'CURRENT_TIMESTAMP';
    $bd = qbi_bd();
    $sql = "INSERT INTO historial_consultas
        (empresa_id, usuario_id, fuente_id, pregunta_usuario, tipo, ejemplo_clave, estado,
         estado_validacion, sql_generado, mensaje_error, duracion_ms, fecha_finalizacion)
        SELECT f.empresa_id, u.id, f.id, :pregunta, :tipo, :ejemplo, :estado,
               :validacion, :sql, :mensaje, :duracion, $finalizacion
        FROM fuentes_datos f
        JOIN empresas e ON e.id = f.empresa_id AND e.estado = 'Activo'
        JOIN usuarios u ON u.empresa_id = f.empresa_id AND u.id = :usuario
                       AND u.activo = 1 AND u.rol IN ('administrador', 'usuario')
        WHERE f.id = :fuente AND f.empresa_id = :empresa AND f.habilitada = 1";
    $consulta = $bd->prepare($sql);
    $consulta->execute($parametros);
    return $consulta->rowCount() === 1 ? (int) $bd->lastInsertId() : null;
}

function qbi_datos_consultas_alcance(string $buscar = '', string $estado = 'Todos'): array
{
    $alcance = 'FROM historial_consultas h
                JOIN fuentes_datos f ON f.id = h.fuente_id AND f.empresa_id = h.empresa_id
                WHERE h.empresa_id = :empresa AND h.usuario_id = :usuario';
    $filtros = [];
    if ($buscar !== '') {
        $alcance .= " AND h.pregunta_usuario LIKE :buscar ESCAPE '!'";
        $filtros['buscar'] = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $buscar) . '%';
    }
    if ($estado !== 'Todos') {
        $alcance .= ' AND h.estado = :estado';
        $filtros['estado'] = match ($estado) {
            'Ejemplo listo' => 'Completada', 'Ejemplo sin resultados' => 'Sin resultados', default => $estado
        };
        if (in_array($estado, ['Ejemplo listo', 'Ejemplo sin resultados'], true)) {
            $alcance .= " AND h.tipo = 'ejemplo' AND h.estado_validacion = 'No aplica'";
        } elseif (in_array($estado, ['Completada', 'Sin resultados'], true)) {
            $alcance .= " AND (h.tipo <> 'ejemplo' OR h.estado_validacion <> 'No aplica')";
        }
    }
    return [$alcance, $filtros];
}

function qbi_datos_consultas_total(array $parametros, string $buscar, string $estado): int
{
    [$alcance, $filtros] = qbi_datos_consultas_alcance($buscar, $estado);
    $consulta = qbi_bd()->prepare("SELECT COUNT(*) $alcance");
    $consulta->execute($parametros + $filtros);
    return (int) $consulta->fetchColumn();
}

function qbi_datos_consultas_listar(array $parametros, int $limite, int $offset = 0, string $buscar = '', string $estado = 'Todos'): array
{
    [$alcance, $filtros] = qbi_datos_consultas_alcance($buscar, $estado);
    $consulta = qbi_bd()->prepare(
        "SELECT h.id, h.pregunta_usuario, h.tipo, h.estado, h.estado_validacion, h.fecha_consulta, f.nombre_conexion AS fuente
         $alcance ORDER BY h.fecha_consulta DESC, h.id DESC LIMIT $limite OFFSET $offset"
    );
    $consulta->execute($parametros + $filtros);
    return $consulta->fetchAll();
}

function qbi_datos_consultas_indicadores(array $parametros): array
{
    [$alcance] = qbi_datos_consultas_alcance();
    $consulta = qbi_bd()->prepare(
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(h.tipo = 'pregunta' AND h.estado = 'Pendiente'), 0) AS pendientes,
                COALESCE(SUM(EXISTS (SELECT 1 FROM reportes r WHERE r.consulta_id = h.id)), 0) AS reportes
         $alcance"
    );
    $consulta->execute($parametros);
    return $consulta->fetch();
}

function qbi_datos_consultas_buscar(int $id, array $parametros): ?array
{
    [$alcance] = qbi_datos_consultas_alcance();
    $consulta = qbi_bd()->prepare(
        'SELECT h.id, h.pregunta_usuario, h.tipo, h.ejemplo_clave, h.estado, h.estado_validacion,
                h.sql_generado, h.mensaje_error, h.duracion_ms,
                h.fecha_consulta, f.nombre_conexion AS fuente ' . $alcance . ' AND h.id = :id'
    );
    $consulta->execute($parametros + ['id' => $id]);
    return $consulta->fetch() ?: null;
}

function qbi_datos_resultados_guardar(int $id, array $columnas, array $filas, bool $truncado = false): void
{
    $consulta = qbi_bd()->prepare(
        'INSERT INTO resultados_consulta (consulta_id, columnas, filas, filas_guardadas, truncado)
         VALUES (:id, :columnas, :filas, :total, :truncado)'
    );
    $consulta->execute([
        'id' => $id, 'columnas' => json_encode($columnas, JSON_THROW_ON_ERROR),
        'filas' => json_encode($filas, JSON_THROW_ON_ERROR), 'total' => count($filas),
        'truncado' => (int) $truncado
    ]);
}

function qbi_datos_resultados_buscar(int $id, array $parametros): ?array
{
    $consulta = qbi_bd()->prepare(
        'SELECT r.columnas, r.filas, r.filas_guardadas, r.truncado
         FROM resultados_consulta r JOIN historial_consultas h ON h.id = r.consulta_id
         WHERE r.consulta_id = :id AND h.empresa_id = :empresa AND h.usuario_id = :usuario'
    );
    $consulta->execute(['id' => $id] + $parametros);
    $resultado = $consulta->fetch();
    return $resultado ? qbi_datos_resultados_decodificar($resultado) : null;
}

function qbi_datos_resultados_decodificar(array $fila): array
{
    $fila['columnas'] = json_decode($fila['columnas'], true, 32, JSON_THROW_ON_ERROR);
    $fila['filas'] = json_decode($fila['filas'], true, 32, JSON_THROW_ON_ERROR);
    return $fila;
}

function qbi_datos_ejemplos(): array
{
    $ruta = __DIR__ . '/ejemplos.json';
    if (!is_file($ruta)) {
        throw new RuntimeException('Faltan los datos de los ejemplos.');
    }
    return json_decode(file_get_contents($ruta), true, 32, JSON_THROW_ON_ERROR);
}
