<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once dirname(__DIR__) . '/acceso-datos/fuentes.php';

function qbi_fuentes_lista(string $buscar = '', string $estado = 'todos'): array
{
    return qbi_datos_fuentes_lista(qbi_usuario()['empresa_id'], $buscar, $estado);
}

function qbi_fuentes_buscar(int $id, bool $bloquear = false): ?array
{
    return qbi_datos_fuentes_buscar(qbi_usuario()['empresa_id'], $id, $bloquear);
}

function qbi_fuentes_total(): int
{
    return qbi_datos_fuentes_total(qbi_usuario()['empresa_id']);
}

function qbi_fuentes_tablas(int $id): array
{
    return qbi_datos_fuentes_tablas(qbi_usuario()['empresa_id'], $id);
}

function qbi_fuentes_texto(array $entrada, string $campo): string
{
    return is_string($entrada[$campo] ?? null) ? trim($entrada[$campo]) : '';
}

function qbi_fuentes_largo(string $texto): int
{
    $cantidad = preg_match_all('/./us', $texto);
    return $cantidad === false ? -1 : $cantidad;
}

function qbi_fuentes_validar(array $datos): string
{
    $nombre = qbi_fuentes_largo($datos['nombre']);
    if ($nombre < 2 || $nombre > 80) return 'El nombre debe tener entre 2 y 80 caracteres.';
    if (!in_array($datos['motor'], ['MySQL', 'MariaDB'], true)) return 'Selecciona un motor válido.';
    if (!preg_match('/^[a-zA-Z0-9_.:\[\]-]{1,255}$/D', $datos['servidor'])) {
        return 'Escribe un servidor válido, sin espacios, rutas ni punto y coma.';
    }
    if (filter_var($datos['puerto'], FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 65535]]) === false) {
        return 'El puerto debe ser un número entero entre 1 y 65535.';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{1,64}$/D', $datos['base'])) {
        return 'La base debe tener entre 1 y 64 letras, números o guiones bajos.';
    }
    $usuario = qbi_fuentes_largo($datos['usuario']);
    if ($usuario < 1 || $usuario > 128 || preg_match('/[\x00-\x1F\x7F]/', $datos['usuario'])) {
        return 'Escribe un usuario de conexión válido de hasta 128 caracteres.';
    }
    $descripcion = qbi_fuentes_largo($datos['descripcion']);
    if ($descripcion < 0 || $descripcion > 400) return 'La descripción admite hasta 400 caracteres.';
    return '';
}

function qbi_fuentes_guardar(array $datos, ?array $actual): int
{
    $parametros = [
        'empresa' => qbi_usuario()['empresa_id'], 'nombre' => $datos['nombre'],
        'motor' => $datos['motor'], 'servidor' => $datos['servidor'],
        'puerto' => (int) $datos['puerto'], 'base' => $datos['base'],
        'usuario' => $datos['usuario'], 'descripcion' => $datos['descripcion'],
        'habilitada' => $datos['habilitada'] ? 1 : 0
    ];
    $referencia = $actual['referencia_credencial'] ?? null;
    if ($actual !== null) {
        foreach (['motor', 'servidor', 'puerto', 'base', 'usuario'] as $campo) {
            if ((string) $actual[$campo] !== (string) $datos[$campo]) $referencia = null;
        }
    }
    return qbi_datos_fuentes_guardar($parametros, $actual === null ? null : (int) $actual['id'], $referencia);
}
