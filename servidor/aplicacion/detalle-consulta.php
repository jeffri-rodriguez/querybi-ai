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
    $esEjecucion = $esEjemplo ? $fila['estado_validacion'] !== 'No aplica'
        : in_array($fila['estado_validacion'], ['Valida', 'Rechazada'], true);
    $resultado = !$esEjemplo && in_array($fila['estado'], ['Completada', 'Sin resultados'], true)
        ? qbi_resultados_buscar((int) $fila['id']) : null;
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
            <p class="mensaje" role="status"><?= $fila['estado'] === 'Pendiente'
                ? 'Pregunta registrada como pendiente.' : 'Pregunta registrada en tu historial.' ?></p>
        <?php endif; ?>
        <section class="tarjeta">
            <h2>Pregunta registrada</h2>
            <p id="pregunta-detalle" class="pregunta-registrada"><?= qbi_texto($fila['pregunta_usuario']) ?></p>
            <div class="dos-columnas">
                <div><h3>Fuente</h3><p><?= qbi_texto($fila['fuente']) ?></p></div>
                <div><h3>Fecha</h3><p><?= qbi_consultas_fecha($fila['fecha_consulta']) ?></p></div>
                <div><h3>Tipo</h3><p><?= $esEjecucion ? 'Consulta de lectura' : ($esEjemplo ? 'Ejemplo preparado' : 'Pregunta propia') ?></p></div>
                <div><h3>Estado</h3><p><?= qbi_texto(qbi_consultas_etiqueta_estado($fila)) ?></p></div>
                <?php if ($esEjecucion): ?>
                    <div><h3>Validación</h3><p><?= qbi_texto($fila['estado_validacion']) ?></p></div>
                    <?php if ($fila['duracion_ms'] !== null): ?>
                        <div><h3>Tiempo de procesamiento</h3><p><?= (int) $fila['duracion_ms'] ?> ms</p></div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <?php if ($fila['mensaje_error'] && ($esEjecucion || $fila['estado'] === 'Pendiente')): ?>
                <p class="aviso"><?= qbi_texto($fila['mensaje_error']) ?></p>
            <?php elseif ($esEjemplo && !$esEjecucion): ?>
                <p class="aviso"><?= $ejemploDisponible ? 'Este registro corresponde a un ejemplo preparado con datos ficticios.' : 'El ejemplo asociado a este registro ya no está disponible.' ?></p>
            <?php elseif ($fila['estado'] === 'Pendiente'): ?>
                <p class="aviso">Tu pregunta quedó pendiente. Revisa las opciones disponibles desde Consultas.</p>
            <?php endif; ?>
            <div class="acciones">
                <?php if ($ejemploDisponible): ?>
                    <a href="ejemplos.php?consulta=<?= $id ?>" class="boton"><?= $esEjecucion ? 'Ver ejecución' : 'Ver ejemplo preparado' ?></a>
                <?php endif; ?>
                <a href="consultas.php" class="boton boton-secundario">Nueva pregunta</a>
            </div>
        </section>
        <?php if ($resultado !== null): ?>
            <section class="tarjeta espacio-superior">
                <div class="resumen-resultado">
                    <h2>Resultado de la consulta</h2>
                    <?php if ($resultado['filas']): ?>
                        <form action="reportes.php" method="post">
                            <input type="hidden" name="token" value="<?= qbi_texto(qbi_token()) ?>">
                            <input type="hidden" name="accion" value="guardar">
                            <input type="hidden" name="consulta" value="<?= $id ?>">
                            <button class="boton boton-secundario" type="submit">Guardar reporte</button>
                        </form>
                    <?php endif; ?>
                </div>
                <?php if ($resultado['filas']): ?>
                    <?php if ($resultado['truncado']): ?>
                        <p class="aviso">Se muestran las filas guardadas hasta el límite de la consulta.</p>
                    <?php endif; ?>
                    <div class="tabla-contenedor espacio-superior">
                        <table>
                            <caption>Filas guardadas</caption>
                            <thead><tr>
                                <?php foreach ($resultado['columnas'] as $columna): ?>
                                    <th scope="col"><?= qbi_texto((string) $columna) ?></th>
                                <?php endforeach; ?>
                            </tr></thead>
                            <tbody>
                                <?php foreach ($resultado['filas'] as $valores): ?>
                                    <tr>
                                        <?php foreach ($valores as $celda): ?>
                                            <td><?= qbi_texto((string) $celda) ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p>La consulta se ejecutó y no devolvió filas.</p>
                <?php endif; ?>
                <?php if ($fila['sql_generado'] !== null): ?>
                    <details class="espacio-superior">
                        <summary>Ver SQL ejecutado</summary>
                        <pre class="sql"><code><?= qbi_texto($fila['sql_generado']) ?></code></pre>
                    </details>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
    </div>

    <footer class="pie">
        <?php require dirname(__DIR__) . '/compartido/pie-marca.php'; ?>
    </footer>
</body>
</html>
