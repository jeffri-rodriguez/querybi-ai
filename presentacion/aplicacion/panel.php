<?php
require_once __DIR__ . '/../compartido/sesion.php';
require_once dirname(__DIR__, 2) . '/logica-negocio/consultas.php';

qbi_requerir(['administrador', 'usuario']);
$ruta = 'presentacion/aplicacion/panel.php';
qbi_consultas_permitir(['GET'], $ruta);
try {
    [$indicadores, $registros] = qbi_consultas_panel();
} catch (Throwable $error) {
    qbi_registrar_error_bd($error);
    qbi_pagina_error(503, 'Servicio no disponible', 'No se pudo cargar el panel.', 'presentacion/index.html');
}
$leyenda = 'Consultas recientes';
$vacio = 'Todavía no tienes consultas. Registra una pregunta o explora un ejemplo.';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel | QueryBI AI</title>
    <link rel="icon" href="../assets/imagenes/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/estilos.css">
    <link rel="stylesheet" href="../assets/css/aplicacion.css">
    <link rel="stylesheet" href="../assets/css/consultas.css">
    <script src="../assets/js/principal.js" defer></script>
    <script src="../assets/js/panel.js" defer></script>
</head>
<body>
    <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>
    <?php require __DIR__ . '/../compartido/navegacion.php'; ?>

    <main id="contenido" class="contenido-app">
        <div class="cabecera-seccion">
            <h1>Panel</h1>
        </div>
        <section class="tarjeta resumen-panel">
            <h2 id="saludo">Hola, <?= qbi_texto(qbi_usuario()['nombre']) ?></h2>
            <div class="acciones">
                <a href="consultas.php" class="boton">Nueva pregunta</a>
                <a href="ejemplos.php" class="boton boton-secundario">Explorar ejemplos</a>
            </div>
        </section>

        <div class="tres-columnas espacio-superior">
            <section class="tarjeta">
                <h2>Consultas</h2>
                <p id="cantidad-consultas" class="importe"><?= (int) $indicadores['total'] ?></p>
                <a href="historial.php">Abrir historial</a>
            </section>
            <section class="tarjeta">
                <h2>Preguntas pendientes</h2>
                <p id="cantidad-pendientes" class="importe"><?= (int) $indicadores['pendientes'] ?></p>
                <a href="historial.php?estado=Pendiente">Ver preguntas pendientes</a>
            </section>
            <section class="tarjeta">
                <h2>Reportes</h2>
                <p id="cantidad-reportes" class="importe"><?= (int) $indicadores['reportes'] ?></p>
                <a href="reportes.php">Abrir reportes</a>
            </section>
        </div>

        <section class="tarjeta espacio-superior">
            <h2>Actividad reciente</h2>
            <?php require __DIR__ . '/../compartido/tabla-consultas.php'; ?>
        </section>
    </main>
    </div>

    <footer class="pie">
        <?php require dirname(__DIR__) . '/compartido/pie-marca.php'; ?>
    </footer>
</body>
</html>
