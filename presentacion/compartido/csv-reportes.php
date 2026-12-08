<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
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
