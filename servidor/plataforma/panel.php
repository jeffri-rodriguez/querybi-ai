<?php
require_once __DIR__ . '/../compartido/sesion.php';

qbi_requerir(['superadministrador']);

try {
    $indicadores = qbi_bd()->query(
        "SELECT (SELECT COUNT(*) FROM empresas) AS empresas,
                (SELECT COUNT(*) FROM empresas WHERE estado = 'Activo') AS empresas_activas,
                (SELECT COUNT(*) FROM usuarios WHERE rol = 'administrador') AS administradores"
    )->fetch();
} catch (Throwable $error) {
    qbi_registrar_error_bd($error);
    qbi_pagina_error(503, 'Servicio no disponible', 'No se pudo cargar el panel general.', 'cliente/index.html');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Plataforma | QueryBI AI</title>

    <link rel="icon" href="../../cliente/assets/imagenes/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../../cliente/assets/css/estilos.css">
    <link rel="stylesheet" href="../../cliente/assets/css/aplicacion.css">

    <script src="../../cliente/assets/js/principal.js" defer></script>
    <script src="../../cliente/assets/js/plataforma.js" defer></script>
</head>
<body>
    <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>

    <?php require __DIR__ . '/../compartido/navegacion.php'; ?>

    <main id="contenido" class="contenido-app">
        <div class="cabecera-seccion">
            <div>
                <span class="rotulo">Administración de la plataforma</span>
                <h1>Panel general</h1>

                <p id="saludo-plataforma" class="texto-secundario">
                    Bienvenido, <?= qbi_texto(qbi_usuario()['nombre']) ?>.
                </p>
            </div>
        </div>

        <div class="tres-columnas">
            <section class="tarjeta">
                <h2>Empresas</h2>
                <p class="importe" id="cantidad-empresas"><?= (int) $indicadores['empresas'] ?></p>
                <a href="empresas.php">Gestionar empresas</a>
            </section>

            <section class="tarjeta">
                <h2>Empresas activas</h2>
                <p class="importe" id="cantidad-empresas-activas"><?= (int) $indicadores['empresas_activas'] ?></p>
            </section>

            <section class="tarjeta">
                <h2>Administradores de empresa</h2>
                <p class="importe" id="cantidad-administradores"><?= (int) $indicadores['administradores'] ?></p>
                <a href="administradores.php">Gestionar administradores</a>
            </section>
        </div>
    </main>
    </div>

    <footer class="pie">
        <?php require dirname(__DIR__) . '/compartido/pie-marca.php'; ?>
    </footer>
</body>
</html>
