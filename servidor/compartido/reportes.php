<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/consultas.php';

const QBI_REPORTES_RUTA = 'servidor/aplicacion/reportes.php';
const QBI_REPORTES_PERMISO = 'h.empresa_id = :empresa AND h.usuario_id = :usuario';

function qbi_reportes_parametros(): array
{
    $cuenta = qbi_usuario();
    return ['empresa' => $cuenta['empresa_id'], 'usuario' => $cuenta['id']];
}

function qbi_reportes_listar(): array
{
    $consulta = qbi_bd()->prepare(
        'SELECT r.id, r.titulo, r.creacion, f.nombre_conexion AS fuente
         FROM reportes r JOIN historial_consultas h ON h.id = r.consulta_id
         JOIN fuentes_datos f ON f.id = h.fuente_id AND f.empresa_id = h.empresa_id
         WHERE ' . QBI_REPORTES_PERMISO . ' ORDER BY r.creacion DESC, r.id DESC'
    );
    $consulta->execute(qbi_reportes_parametros());
    return $consulta->fetchAll();
}

function qbi_reportes_abrir(int $id): array
{
    $consulta = qbi_bd()->prepare(
        'SELECT r.id, r.consulta_id, r.titulo, r.descripcion, r.creacion,
                h.estado_validacion, f.nombre_conexion AS fuente, d.columnas, d.filas, d.truncado
         FROM reportes r JOIN historial_consultas h ON h.id = r.consulta_id
         JOIN fuentes_datos f ON f.id = h.fuente_id AND f.empresa_id = h.empresa_id
         JOIN resultados_consulta d ON d.consulta_id = h.id
         WHERE r.id = :id AND ' . QBI_REPORTES_PERMISO
    );
    $consulta->execute(['id' => $id] + qbi_reportes_parametros());
    $fila = $consulta->fetch();
    if (!$fila) {
        throw new DomainException('El reporte solicitado no está disponible en tu cuenta.', 404);
    }
    return qbi_resultados_decodificar($fila);
}

function qbi_reportes_guardar(int $id): int
{
    $bd = qbi_bd();
    $bd->beginTransaction();
    try {
        // Serializa la creación del reporte y de la copia de sus filas por consulta.
        $consulta = $bd->prepare(
            'SELECT h.pregunta_usuario, h.tipo, h.ejemplo_clave, h.estado, h.estado_validacion
             FROM historial_consultas h WHERE h.id = :id AND ' . QBI_REPORTES_PERMISO . ' FOR UPDATE'
        );
        $consulta->execute(['id' => $id] + qbi_reportes_parametros());
        $origen = $consulta->fetch();
        if (!$origen) {
            throw new DomainException('La consulta solicitada no está disponible en tu historial.', 404);
        }
        $consulta = $bd->prepare('SELECT id FROM reportes WHERE consulta_id = :id');
        $consulta->execute(['id' => $id]);
        $existente = $consulta->fetchColumn();
        if ($existente !== false) {
            $bd->commit();
            return (int) $existente;
        }
        if ($origen['estado'] !== 'Completada') {
            throw new DomainException('Elige una consulta completada con filas para guardar un reporte.', 422);
        }
        $ejemplo = $origen['tipo'] === 'ejemplo'
            ? (qbi_ejemplos_datos()[$origen['ejemplo_clave'] ?? ''] ?? null) : null;
        $resultado = qbi_resultados_buscar($id);
        if ($resultado === null && $origen['estado_validacion'] === 'No aplica' && $ejemplo && $ejemplo['filas']) {
            qbi_resultados_guardar($bd, $id, $ejemplo['columnas'], $ejemplo['filas']);
        } elseif (!$resultado || (int) $resultado['filas_guardadas'] < 1) {
            throw new DomainException('La consulta no tiene filas disponibles para un reporte.', 422);
        }
        preg_match('/\A.{1,150}/us', $origen['pregunta_usuario'], $tituloPregunta);
        $consulta = $bd->prepare('INSERT INTO reportes (consulta_id, titulo) VALUES (:id, :titulo)');
        $consulta->execute(['id' => $id, 'titulo' => $ejemplo['titulo'] ?? $tituloPregunta[0] ?? ('Consulta ' . $id)]);
        $reporte = (int) $bd->lastInsertId();
        $bd->commit();
        return $reporte;
    } catch (Throwable $error) {
        if ($bd->inTransaction()) {
            $bd->rollBack();
        }
        throw $error;
    }
}

function qbi_reportes_editar(int $id, string $titulo, string $descripcion): void
{
    $consulta = qbi_bd()->prepare(
        'UPDATE reportes r JOIN historial_consultas h ON h.id = r.consulta_id
         SET r.titulo = :titulo, r.descripcion = :descripcion
         WHERE r.id = :id AND ' . QBI_REPORTES_PERMISO
    );
    $consulta->execute(['id' => $id, 'titulo' => $titulo, 'descripcion' => $descripcion === '' ? null : $descripcion]
        + qbi_reportes_parametros());
    if ($consulta->rowCount() === 0) {
        // Una edición sin cambios devuelve cero filas afectadas.
        qbi_reportes_abrir($id);
    }
}

function qbi_reportes_eliminar(int $id): void
{
    $consulta = qbi_bd()->prepare(
        'DELETE r FROM reportes r JOIN historial_consultas h ON h.id = r.consulta_id
         WHERE r.id = :id AND ' . QBI_REPORTES_PERMISO
    );
    $consulta->execute(['id' => $id] + qbi_reportes_parametros());
    if ($consulta->rowCount() !== 1) {
        throw new DomainException('El reporte solicitado no está disponible en tu cuenta.', 404);
    }
}

function qbi_reportes_celda_csv($valor): string
{
    $texto = (string) $valor;
    // Mantener valores numéricos y neutralizar texto interpretable como fórmula.
    if (is_string($valor) && !preg_match('/\A-?[0-9]+(?:\.[0-9]+)?\z/', $texto)
        && preg_match('/\A[\p{Z}\s]*(?:[=+@\-＝＋＠－]|[\t\r\n])/u', $texto)) {
        return "'" . $texto;
    }
    return $texto;
}

function qbi_reportes_csv(array $reporte): void
{
    $flujo = fopen('php://output', 'wb');
    if ($flujo === false) {
        throw new RuntimeException('No se pudo abrir la salida de CSV.');
    }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="reporte-querybi-' . (int) $reporte['id'] . '.csv"');
    header('X-Content-Type-Options: nosniff');
    fwrite($flujo, "\xEF\xBB\xBF");
    fputcsv($flujo, array_map('qbi_reportes_celda_csv', $reporte['columnas']), ',', '"', '');
    foreach ($reporte['filas'] as $fila) {
        fputcsv($flujo, array_map('qbi_reportes_celda_csv', $fila), ',', '"', '');
    }
    fclose($flujo);
    exit;
}
