<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once dirname(__DIR__) . '/acceso-datos/gestion.php';

function qbi_gestion_registros(string $tipo, ?int $id, string $buscar, string $estado): array
{
    return qbi_datos_gestion_registros(qbi_usuario()['empresa_id'], $tipo, $id, $buscar, $estado);
}

function qbi_gestion_indicadores(): array
{
    return qbi_datos_gestion_indicadores();
}

function qbi_gestion_texto(array $origen, string $campo): string
{
    return is_string($origen[$campo] ?? null) ? trim($origen[$campo]) : '';
}

function qbi_gestion_id(string $valor): ?int
{
    $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => [
        'min_range' => 1,
        'max_range' => 4294967295
    ]]);
    return $id === false ? null : $id;
}

function qbi_gestion_validar(string $tipo, array $datos, ?array $actual, string $clave, mixed $estadoEnviado): string
{
    $largo = preg_match_all('/./us', $datos['nombre']);
    if ($largo < 2 || $largo > 80) {
        return 'El nombre debe tener entre 2 y 80 caracteres.';
    }
    if (strlen($datos['correo']) > 120 || !filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
        return 'Escribe un correo válido de hasta 120 caracteres.';
    }
    if ($estadoEnviado !== null && $estadoEnviado !== '1') {
        return 'Selecciona un estado válido.';
    }
    if ($tipo === 'empresas') {
        return preg_match('/\A[0-9]{11}\z/', $datos['ruc'])
            ? '' : 'El RUC debe contener exactamente 11 dígitos.';
    }
    if (qbi_gestion_id((string) $datos['empresa_id']) === null) {
        return 'Selecciona una empresa válida.';
    }
    if ($actual === null
        && (preg_match_all('/./us', $clave) < 8 || strlen($clave) > 72
            || trim($clave) === '' || str_contains($clave, "\0"))) {
        return 'La contraseña debe tener al menos 8 caracteres y un máximo de 72 bytes.';
    }
    return '';
}

function qbi_gestion_guardar_empresa(array $datos, ?array $actual): int
{
    $parametros = [
        'nombre' => $datos['nombre'], 'correo' => $datos['correo'], 'ruc' => $datos['ruc'],
        'estado' => $datos['activo'] ? 'Activo' : 'Inactivo'
    ];
    $id = $actual === null ? null : (int) $actual['id'];
    if ($id !== null) {
        $estado = qbi_datos_gestion_estado_empresa($id);
        if ($estado === false) {
            throw new DomainException('La empresa ya no está disponible.');
        }
        if ($estado === 'Activo' && !$datos['activo'] && qbi_datos_gestion_empresa_tiene_administradores($id)) {
            throw new DomainException('Desactiva primero las cuentas de administrador de esta empresa.');
        }
    }
    return qbi_datos_gestion_guardar_empresa($parametros, $id);
}

function qbi_gestion_guardar_cuenta(string $tipo, array $datos, ?array $actual, ?string $hash): int
{
    $empresa = (int) $datos['empresa_id'];
    // Serializa los cambios de cuentas con la desactivación de la empresa.
    $estado = qbi_datos_gestion_estado_empresa($empresa);
    if ($estado === false) {
        throw new DomainException('La empresa seleccionada no está disponible.');
    }
    if ($tipo === 'usuarios') {
        $actorActivo = qbi_datos_gestion_administrador_activo(qbi_usuario()['id'], $empresa);
        if ($estado !== 'Activo' || !$actorActivo) {
            throw new DomainException('Tu cuenta ya no está habilitada para gestionar usuarios.');
        }
    }
    if ($datos['activo'] && $estado !== 'Activo') {
        throw new DomainException('Activa la empresa antes de habilitar esta cuenta.');
    }

    $parametros = [
        'nombre' => $datos['nombre'], 'correo' => $datos['correo'],
        'activo' => $datos['activo'] ? 1 : 0, 'empresa' => $empresa,
        'rol' => $tipo === 'usuarios' ? 'usuario' : 'administrador'
    ];
    $id = $actual === null ? null : (int) $actual['id'];
    if ($id !== null && !qbi_datos_gestion_cuenta_disponible($id, $empresa, $parametros['rol'])) {
        throw new DomainException('La cuenta ya no está disponible.');
    }
    return qbi_datos_gestion_guardar_cuenta($parametros, $id, $hash);
}

function qbi_gestion_guardar(string $tipo, array $datos, ?array $actual, string $clave): int
{
    $hash = $tipo !== 'empresas' && $actual === null ? password_hash($clave, PASSWORD_BCRYPT) : null;
    return qbi_datos_transaccion(static fn(): int => $tipo === 'empresas'
        ? qbi_gestion_guardar_empresa($datos, $actual)
        : qbi_gestion_guardar_cuenta($tipo, $datos, $actual, $hash));
}
