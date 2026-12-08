<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once dirname(__DIR__, 2) . '/logica-negocio/consultas.php';

function qbi_consultas_abrir($valor, string $volver = 'presentacion/aplicacion/historial.php'): array
{
    $id = qbi_consultas_id($valor);
    if ($id === null) {
        qbi_pagina_error(400, 'Identificador no válido', 'Abre una consulta desde tu historial.', $volver);
    }
    $fila = qbi_consultas_buscar($id);
    if (!$fila) {
        qbi_pagina_error(404, 'Consulta no disponible', 'La consulta solicitada no está disponible en tu historial.', $volver);
    }
    return $fila;
}
