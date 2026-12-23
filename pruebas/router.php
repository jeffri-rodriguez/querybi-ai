<?php

// El servidor PHP integrado no interpreta las reglas de Apache.
$ruta = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$prefijo = '/querybi-ai/';
if (!is_string($ruta) || !str_starts_with($ruta, $prefijo)) {
    return false;
}

$relativa = substr($ruta, strlen($prefijo));
$raiz = rtrim($_SERVER['DOCUMENT_ROOT'], '/\\') . '/querybi-ai';

if (preg_match('~^(?:app|bootstrap|config|database|resources|routes|storage|vendor|tests|pruebas)(?:/|$)~i', $relativa)
    || preg_match('~^(?:\.env(?:\..*)?|\.git(?:/.*)?|composer\.(?:json|lock)|artisan|README\.md|scriptBD_compatible\.sql)$~i', $relativa)) {
    http_response_code(403);
    return true;
}

if (preg_match('~^presentacion/assets/(?:css|js|imagenes)/[a-zA-Z0-9_-]+\.(css|js|svg)$~D', $relativa, $coincidencia)) {
    $archivo = $raiz . '/public/' . $relativa;
    if (!is_file($archivo)) {
        http_response_code(404);
        return true;
    }
    $tipos = ['css' => 'text/css', 'js' => 'text/javascript', 'svg' => 'image/svg+xml'];
    header('Content-Type: ' . $tipos[$coincidencia[1]]);
    readfile($archivo);
    return true;
}

if ($relativa === '' || $relativa === 'up' || preg_match('~^presentacion/(?:index\.html|paginas/[a-z-]+\.html)$~D', $relativa)) {
    $_SERVER['SCRIPT_FILENAME'] = $raiz . '/index.php';
    $_SERVER['SCRIPT_NAME'] = $prefijo . 'index.php';
    $_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];
    require $_SERVER['SCRIPT_FILENAME'];
    return true;
}

return false;
