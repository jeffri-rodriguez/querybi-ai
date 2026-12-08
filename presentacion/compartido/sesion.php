<?php
declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit;
}
define('QBI_SERVIDOR', true);
require_once dirname(__DIR__, 2) . '/logica-negocio/sesion.php';

session_name('QUERYBI_SESION');
session_start([
    'use_strict_mode' => true,
    'use_only_cookies' => true,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
]);
header('Cache-Control: no-store');

function qbi_texto(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

function qbi_url(string $ruta): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
    $base = rtrim(str_replace('\\', '/', dirname($script, 3)), '/');

    return $base . '/' . ltrim($ruta, '/');
}

function qbi_inicio(): string
{
    return (qbi_usuario()['rol'] ?? '') === 'superadministrador'
        ? 'presentacion/plataforma/panel.php' : 'presentacion/aplicacion/panel.php';
}

function qbi_redirigir(string $ruta): void
{
    header('Location: ' . qbi_url($ruta), true, 303);
    exit;
}

function qbi_token(): string
{
    if (!isset($_SESSION['token'])) {
        $_SESSION['token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['token'];
}

function qbi_token_valido($token): bool
{
    return is_string($token) && hash_equals(qbi_token(), $token);
}

function qbi_pagina_error(int $codigo, string $titulo, string $mensaje, string $destino): void
{
    http_response_code($codigo);
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . qbi_texto($titulo) . ' | QueryBI AI</title>';
    echo '<link rel="stylesheet" href="' . qbi_texto(qbi_url('presentacion/assets/css/estilos.css')) . '"></head>';
    echo '<body><main class="contenedor tarjeta espacio-superior">';
    echo '<h1>' . qbi_texto($titulo) . '</h1><p>' . qbi_texto($mensaje) . '</p>';
    echo '<a class="boton" href="' . qbi_texto(qbi_url($destino)) . '">Volver</a>';
    echo '</main></body></html>';
    exit;
}

function qbi_requerir(array $roles): void
{
    static $revisado = false;
    if (qbi_usuario() === null) qbi_redirigir('presentacion/acceso/login.php');

    if (!$revisado) {
        try {
            if (!qbi_refrescar_usuario()) qbi_redirigir('presentacion/acceso/login.php');
            qbi_fuentes_contexto();
            $revisado = true;
        } catch (Throwable $error) {
            qbi_registrar_error_bd($error);
            qbi_pagina_error(503, 'Servicio no disponible',
                'No se pudo verificar tu cuenta. Intenta nuevamente en unos momentos.', 'presentacion/index.html');
        }
    }
    if (!in_array(qbi_usuario()['rol'], $roles, true)) {
        qbi_pagina_error(403, 'Acceso denegado',
            'Tu cuenta no tiene permiso para abrir esta sección.', qbi_inicio());
    }
}

function qbi_consultas_permitir(array $metodos, string $ruta): void
{
    $metodo = $_SERVER['REQUEST_METHOD'];
    if (!in_array($metodo, $metodos, true)) {
        header('Allow: ' . implode(', ', $metodos));
        qbi_pagina_error(405, 'Método no permitido', 'Usa las opciones de consultas.', $ruta);
    }
    if ($metodo === 'POST' && !qbi_token_valido($_POST['token'] ?? null)) {
        qbi_pagina_error(403, 'Solicitud no válida', 'Vuelve a abrir el formulario.', $ruta);
    }
}
