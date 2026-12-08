<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/consultas.php';
require_once dirname(__DIR__) . '/acceso-datos/reportes.php';

function qbi_reportes_listar(): array
{
    return qbi_datos_reportes_listar(qbi_consultas_propietario());
}

function qbi_reportes_abrir(int $id): array
{
    $reporte = qbi_datos_reportes_abrir($id, qbi_consultas_propietario());
    if (!$reporte) {
        throw new DomainException('El reporte solicitado no está disponible en tu cuenta.', 404);
    }
    return $reporte;
}

function qbi_reportes_guardar(int $id): int
{
    return qbi_datos_transaccion(static function () use ($id): int {
        // El origen se bloquea para guardar un solo reporte y una sola copia de sus filas.
        $origen = qbi_datos_reportes_origen($id, qbi_consultas_propietario());
        if (!$origen) {
            throw new DomainException('La consulta solicitada no está disponible en tu historial.', 404);
        }
        $existente = qbi_datos_reportes_buscar_por_consulta($id);
        if ($existente !== null) {
            return $existente;
        }
        if ($origen['estado'] !== 'Completada') {
            throw new DomainException('Elige una consulta completada con filas para guardar un reporte.', 422);
        }
        $ejemplo = $origen['tipo'] === 'ejemplo'
            ? (qbi_ejemplos_datos()[$origen['ejemplo_clave'] ?? ''] ?? null) : null;
        $resultado = qbi_resultados_buscar($id);
        if ($resultado === null && $origen['estado_validacion'] === 'No aplica' && $ejemplo && $ejemplo['filas']) {
            qbi_datos_resultados_guardar($id, $ejemplo['columnas'], $ejemplo['filas']);
        } elseif (!$resultado || (int) $resultado['filas_guardadas'] < 1) {
            throw new DomainException('La consulta no tiene filas disponibles para un reporte.', 422);
        }
        preg_match('/\A.{1,150}/us', $origen['pregunta_usuario'], $tituloPregunta);
        return qbi_datos_reportes_crear($id, $ejemplo['titulo'] ?? $tituloPregunta[0] ?? ('Consulta ' . $id));
    });
}

function qbi_reportes_editar(int $id, string $titulo, string $descripcion): void
{
    if (qbi_datos_reportes_editar($id, $titulo, $descripcion, qbi_consultas_propietario()) === 0) {
        // Una edición sin cambios devuelve cero filas afectadas.
        qbi_reportes_abrir($id);
    }
}

function qbi_reportes_eliminar(int $id): void
{
    if (qbi_datos_reportes_eliminar($id, qbi_consultas_propietario()) !== 1) {
        throw new DomainException('El reporte solicitado no está disponible en tu cuenta.', 404);
    }
}
