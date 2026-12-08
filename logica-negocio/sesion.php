<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once dirname(__DIR__) . '/acceso-datos/cuentas.php';
require_once dirname(__DIR__) . '/acceso-datos/fuentes.php';

function qbi_usuario(): ?array
{
    // Las sesiones del login antiguo deben volver a autenticarse.
    if (($_SESSION['origen_auth'] ?? '') !== 'mariadb-v1') return null;
    return $_SESSION['usuario'] ?? null;
}

function qbi_nombre_rol(string $rol): string
{
    return [
        'superadministrador' => 'Superadministrador',
        'administrador' => 'Administrador',
        'usuario' => 'Usuario'
    ][$rol] ?? 'Sin rol';
}

function qbi_buscar_cuenta(string $valor, bool $porId = false): ?array
{
    $cuenta = qbi_datos_cuenta($valor, $porId);

    if (!$cuenta || (int) $cuenta['activo'] !== 1
        || !in_array($cuenta['rol'], ['superadministrador', 'administrador', 'usuario'], true)) {
        return null;
    }
    if ($cuenta['rol'] === 'superadministrador') {
        return $cuenta['empresa_id'] === null ? $cuenta : null;
    }
    if ($cuenta['empresa_id'] === null || $cuenta['empresa_estado'] !== 'Activo') {
        return null;
    }
    return $cuenta;
}

function qbi_contexto_cuenta(array $cuenta): array
{
    // Nunca guardar el hash en la sesion ni enviarlo a JavaScript.
    return [
        'id' => (string) $cuenta['id'],
        'nombre' => $cuenta['nombre'],
        'correo' => $cuenta['email'],
        'rol' => $cuenta['rol'],
        'empresa_id' => $cuenta['empresa_id'] === null ? null : (string) $cuenta['empresa_id'],
        'empresa_nombre' => $cuenta['rol'] === 'superadministrador'
            ? 'Plataforma QueryBI' : $cuenta['nombre_empresa']
    ];
}

function qbi_entrar(string $correo, string $clave): bool
{
    $correo = strtolower(trim($correo));
    if (strlen($correo) > 120 || !filter_var($correo, FILTER_VALIDATE_EMAIL)
        || $clave === '' || strlen($clave) > 4096) {
        return false;
    }
    $cuenta = qbi_buscar_cuenta($correo);
    if ($cuenta === null || !password_verify($clave, $cuenta['password'])) return false;

    session_regenerate_id(true);
    $_SESSION = [
        'origen_auth' => 'mariadb-v1',
        'usuario' => qbi_contexto_cuenta($cuenta),
        'token' => bin2hex(random_bytes(32))
    ];
    return true;
}

function qbi_refrescar_usuario(): bool
{
    $usuario = qbi_usuario();
    if ($usuario === null) return false;

    $cuenta = qbi_buscar_cuenta((string) $usuario['id'], true);
    if ($cuenta === null) {
        $_SESSION = [];
        session_regenerate_id(true);
        return false;
    }
    $_SESSION['usuario'] = qbi_contexto_cuenta($cuenta);
    return true;
}

function qbi_fuentes_contexto(): array
{
    static $fuentes = null;
    if ($fuentes !== null) return $fuentes;
    $cuenta = qbi_usuario();
    if ($cuenta === null || $cuenta['empresa_id'] === null) return $fuentes = [];

    $fuentes = [];
    foreach (qbi_datos_fuentes_contexto($cuenta['empresa_id']) as $fila) {
        $fuentes[] = ['id' => (string) $fila['id'], 'nombre' => $fila['nombre_conexion'],
            'habilitada' => (bool) $fila['habilitada']];
    }
    return $fuentes;
}
