<?php
require_once __DIR__ . '/../compartido/sesion.php';
require_once __DIR__ . '/../compartido/consultas.php';

qbi_requerir(['administrador', 'usuario']);
$ruta = 'servidor/aplicacion/consultas.php';
qbi_consultas_permitir(['GET', 'POST'], $ruta);

$fuentes = array_filter(qbi_fuentes_contexto(), static fn(array $fuente): bool => $fuente['habilitada']);
$pregunta = '';
$fuenteId = null;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pregunta = is_string($_POST['pregunta'] ?? null) ? trim($_POST['pregunta']) : '';
    $fuenteId = qbi_consultas_id($_POST['fuente'] ?? null);
    $largo = preg_match_all('/./us', $pregunta);
    if ($largo < 5 || $largo > 1000 || str_contains($pregunta, "\0")) {
        $error = 'Escribe una pregunta de entre 5 y 1000 caracteres.';
    } elseif ($fuenteId === null) {
        $error = 'Selecciona una fuente habilitada de tu empresa.';
    } else {
        try {
            $id = qbi_consultas_guardar($fuenteId, $pregunta);
            if ($id !== null) {
                $_SESSION['consulta_guardada'] = $id;
                qbi_redirigir('servidor/aplicacion/detalle-consulta.php?consulta=' . $id);
            }
            $error = 'Selecciona una fuente habilitada de tu empresa.';
        } catch (Throwable $fallo) {
            qbi_registrar_error_bd($fallo);
            qbi_pagina_error(503, 'Servicio no disponible', 'No se pudo registrar la pregunta.', $ruta);
        }
    }
    http_response_code(422);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultas | QueryBI AI</title>
    <link rel="icon" href="../../cliente/assets/imagenes/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../../cliente/assets/css/estilos.css">
    <link rel="stylesheet" href="../../cliente/assets/css/aplicacion.css">
    <link rel="stylesheet" href="../../cliente/assets/css/consultas.css">
    <script src="../../cliente/assets/js/principal.js" defer></script>
</head>
<body>
    <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>
    <?php require __DIR__ . '/../compartido/navegacion.php'; ?>

    <main id="contenido" class="contenido-app">
        <div class="cabecera-seccion">
            <div>
                <h1>¿Qué necesitas conocer?</h1>
                <p class="texto-secundario">Registra una pregunta asociada a una fuente habilitada.</p>
            </div>
            <a href="historial.php" class="boton boton-secundario">Ver historial</a>
        </div>

        <section class="tarjeta">
            <h2>Tu pregunta</h2>
            <p>La pregunta queda pendiente en tu historial.</p>
            <?php if ($error !== ''): ?>
                <p class="mensaje error" role="alert"><?= qbi_texto($error) ?></p>
            <?php endif; ?>
            <?php if ($fuentes): ?>
                <form id="form-consulta" action="consultas.php" method="post">
                    <input type="hidden" name="token" value="<?= qbi_texto(qbi_token()) ?>">
                    <div class="campo">
                        <label for="fuente">Fuente de datos</label>
                        <select id="fuente" name="fuente" required>
                            <option value="">Selecciona una fuente</option>
                            <?php foreach ($fuentes as $fuente): ?>
                                <option value="<?= (int) $fuente['id'] ?>"<?= (int) $fuente['id'] === $fuenteId ? ' selected' : '' ?>>
                                    <?= qbi_texto($fuente['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="pregunta">¿Qué deseas conocer?</label>
                        <textarea id="pregunta" name="pregunta" minlength="5" maxlength="1000" required><?= qbi_texto($pregunta) ?></textarea>
                    </div>
                    <button id="guardar-pregunta" class="boton" type="submit">Registrar pregunta</button>
                </form>
            <?php else: ?>
                <p class="aviso">Tu empresa necesita una fuente habilitada para registrar preguntas.</p>
            <?php endif; ?>
        </section>
        <section class="tarjeta espacio-superior">
            <h2>Explorar resultados de ejemplo</h2>
            <p>Revisa ejemplos preparados o ejecuta consultas de lectura sobre Tienda Demo.</p>
            <a href="ejemplos.php" class="boton boton-secundario">Abrir ejemplos</a>
        </section>
    </main>
    </div>

    <footer class="pie">
        <?php require dirname(__DIR__) . '/compartido/pie-marca.php'; ?>
    </footer>
</body>
</html>
