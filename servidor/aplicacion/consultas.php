<?php
require_once __DIR__ . '/../compartido/sesion.php';
require_once __DIR__ . '/../compartido/lectura.php';

qbi_requerir(['administrador', 'usuario']);
$ruta = 'servidor/aplicacion/consultas.php';
qbi_consultas_permitir(['GET', 'POST'], $ruta);

try {
    $fuentes = array_column(array_filter(qbi_fuentes_contexto(), static fn(array $fuente): bool => $fuente['habilitada']), null, 'id');
    $preguntasDemo = isset($fuentes[QBI_FUENTE_EJEMPLOS])
        ? array_intersect_key(qbi_ejemplos_datos(), qbi_lectura_planes()) : [];
    $pregunta = '';
    $fuenteId = count($fuentes) === 1 ? (int) array_key_first($fuentes) : null;
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $pregunta = is_string($_POST['pregunta'] ?? null) ? trim($_POST['pregunta']) : '';
        $fuenteId = qbi_consultas_id($_POST['fuente'] ?? null);
        $largo = preg_match_all('/./us', $pregunta);
        if ($largo < 5 || $largo > 1000 || str_contains($pregunta, "\0")) {
            $error = 'Escribe una pregunta de entre 5 y 1000 caracteres.';
        } elseif ($fuenteId === null || !isset($fuentes[$fuenteId])) {
            $error = 'Selecciona una fuente habilitada de tu empresa.';
        } else {
            $consulta = $fuenteId === QBI_FUENTE_EJEMPLOS ? qbi_lectura_reconocer($pregunta, $preguntasDemo) : null;
            $id = $consulta === null ? qbi_consultas_guardar($fuenteId, $pregunta) : qbi_lectura_ejecutar($consulta, $pregunta);
            if ($id !== null) {
                $_SESSION['consulta_guardada'] = $id;
                qbi_redirigir('servidor/aplicacion/detalle-consulta.php?consulta=' . $id);
            }
            $error = 'Selecciona una fuente habilitada de tu empresa.';
        }
        http_response_code(422);
    } else {
        $clave = $_GET['ejemplo'] ?? null;
        if (is_string($clave) && isset($preguntasDemo[$clave])) {
            $pregunta = $preguntasDemo[$clave]['pregunta'];
            $fuenteId = QBI_FUENTE_EJEMPLOS;
        }
    }
} catch (Throwable $fallo) {
    qbi_registrar_error_bd($fallo);
    qbi_pagina_error(503, 'Servicio no disponible', 'No se pudo cargar o registrar la pregunta.', $ruta);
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
                <p class="texto-secundario">Elige una fuente de datos y escribe tu pregunta.</p>
            </div>
            <a href="historial.php" class="boton boton-secundario">Ver historial</a>
        </div>

        <section class="tarjeta">
            <h2>Tu pregunta</h2>
            <?php if ($error !== ''): ?>
                <p class="mensaje error" role="alert"><?= qbi_texto($error) ?></p>
            <?php endif; ?>
            <?php if ($fuentes): ?>
                <?php if ($preguntasDemo): ?>
                    <p>Las preguntas compatibles con Tienda Demo ejecutan una consulta de solo lectura. Las demás quedan pendientes en tu historial.</p>
                    <details class="espacio-superior">
                        <summary>Preguntas disponibles en Tienda Demo</summary>
                        <ul>
                            <?php foreach ($preguntasDemo as $clave => $modelo): ?>
                                <li><a href="consultas.php?ejemplo=<?= rawurlencode($clave) ?>#pregunta"><?= qbi_texto($modelo['pregunta']) ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </details>
                <?php else: ?>
                    <p>Las preguntas de tus fuentes se registran como pendientes en tu historial.</p>
                <?php endif; ?>
                <form id="form-consulta" action="consultas.php" method="post" class="espacio-superior">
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
                    <button id="guardar-pregunta" class="boton" type="submit">Enviar pregunta</button>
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
