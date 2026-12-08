<?php
require_once __DIR__ . '/../compartido/sesion.php';
require_once __DIR__ . '/../compartido/consultas.php';

qbi_requerir(['administrador', 'usuario']);
$ruta = 'servidor/aplicacion/historial.php';
qbi_consultas_permitir(['GET'], $ruta);
try {
    $fila = qbi_consultas_abrir($_GET['consulta'] ?? null);
    $esEjemplo = $fila['tipo'] === 'ejemplo';
    $ejemploDisponible = $esEjemplo && isset(qbi_ejemplos_datos()[$fila['ejemplo_clave'] ?? '']);
} catch (Throwable $error) {
    qbi_registrar_error_bd($error);
    qbi_pagina_error(503, 'Servicio no disponible', 'No se pudo cargar la consulta.', $ruta);
}
$id = (int) $fila['id'];
$guardada = ($_SESSION['consulta_guardada'] ?? null) === $id;
if ($guardada) {
    unset($_SESSION['consulta_guardada']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle de consulta | QueryBI AI</title>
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
            <h1>Detalle de consulta</h1>
            <a href="historial.php">Volver al historial</a>
        </div>
        <?php if ($guardada): ?>
            <p class="mensaje" role="status">Pregunta registrada como pendiente.</p>
        <?php endif; ?>
        <section class="tarjeta">
            <h2>Pregunta registrada</h2>
            <p id="pregunta-detalle" class="pregunta-registrada"><?= qbi_texto($fila['pregunta_usuario']) ?></p>
            <div class="dos-columnas">
                <div><h3>Fuente</h3><p><?= qbi_texto($fila['fuente']) ?></p></div>
                <div><h3>Fecha</h3><p><?= qbi_consultas_fecha($fila['fecha_consulta']) ?></p></div>
                <div><h3>Tipo</h3><p><?= $esEjemplo ? 'Ejemplo' : 'Pregunta propia' ?></p></div>
                <div><h3>Estado</h3><p><?= qbi_texto(qbi_consultas_etiqueta_estado($fila)) ?></p></div>
            </div>
            <?php if ($esEjemplo): ?>
                <p class="aviso"><?= $ejemploDisponible ? 'Este registro corresponde a un ejemplo preparado con datos ficticios.' : 'El ejemplo asociado a este registro ya no está disponible.' ?></p>
            <?php elseif ($fila['estado'] === 'Pendiente'): ?>
                <p class="aviso">Tu pregunta está guardada y espera procesamiento.</p>
            <?php endif; ?>
            <div class="acciones">
                <?php if ($ejemploDisponible): ?>
                    <a href="ejemplos.php?consulta=<?= $id ?>" class="boton">Ver ejemplo preparado</a>
                <?php endif; ?>
                <a href="consultas.php" class="boton boton-secundario">Nueva pregunta</a>
            </div>
        </section>
    </main>
    </div>

    <footer class="pie">
        <?php require dirname(__DIR__) . '/compartido/pie-marca.php'; ?>
    </footer>
</body>
</html>
