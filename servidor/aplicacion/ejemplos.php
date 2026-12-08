<?php
require_once __DIR__ . '/../compartido/sesion.php';
require_once __DIR__ . '/../compartido/lectura.php';

qbi_requerir(['administrador', 'usuario']);
$ruta = 'servidor/aplicacion/ejemplos.php';
qbi_consultas_permitir(['GET', 'POST'], $ruta);
$error = '';
try {
    $ejemplos = qbi_ejemplos_datos();
    $fuenteDemo = qbi_fuentes_buscar(QBI_FUENTE_EJEMPLOS);
    $lecturaDisponible = qbi_lectura_configuracion($fuenteDemo) !== null;
    $clave = $_GET['ejemplo'] ?? 'mensual';
    $registro = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $clave = $_POST['ejemplo'] ?? null;
        $accion = $_POST['accion'] ?? 'preparado';
        if (!is_string($clave) || !isset($ejemplos[$clave]) || !in_array($accion, ['preparado', 'ejecutar'], true)) {
            $error = 'Selecciona un ejemplo disponible.';
        } else {
            $ejemplo = $ejemplos[$clave];
            try {
                $id = $accion === 'ejecutar'
                    ? qbi_lectura_ejecutar($ejemplo)
                    : qbi_consultas_guardar(QBI_FUENTE_EJEMPLOS, $ejemplo['pregunta'], $ejemplo);
                if ($id !== null) {
                    qbi_redirigir($ruta . '?consulta=' . $id);
                }
                $error = 'Tienda Demo no está habilitada para tu empresa.';
            } catch (DomainException $rechazo) {
                $error = $rechazo->getMessage();
            }
        }
        http_response_code(422);
    } elseif (array_key_exists('consulta', $_GET)) {
        $registro = qbi_consultas_abrir($_GET['consulta'], $ruta);
        $clave = $registro['ejemplo_clave'] ?? '';
        if ($registro['tipo'] !== 'ejemplo' || !isset($ejemplos[$clave])) {
            qbi_pagina_error(404, 'Ejemplo no disponible', 'El registro no tiene un ejemplo para abrir.', $ruta);
        }
    }
    $clave = is_string($clave) && isset($ejemplos[$clave]) ? $clave : 'mensual';
    $resultado = null;
    if ($registro) {
        if ($registro['estado_validacion'] === 'No aplica') {
            $resultado = $ejemplos[$clave];
            $guardado = qbi_resultados_buscar((int) $registro['id']);
            if ($guardado !== null) {
                $resultado['columnas'] = $guardado['columnas'];
                $resultado['filas'] = $guardado['filas'];
            }
        } else {
            $resultado = qbi_lectura_resultado($registro, $ejemplos[$clave]);
        }
    }
    $datosEjemplo = [
        'preguntas' => array_map(static fn(array $item): string => $item['pregunta'], $ejemplos),
        'resultado' => $resultado
    ];
} catch (Throwable $fallo) {
    qbi_registrar_error_bd($fallo);
    qbi_pagina_error(503, 'Servicio no disponible', 'No se pudo cargar o guardar el ejemplo.', 'servidor/aplicacion/historial.php');
}
?>

<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="QueryBI AI: prototipo académico de consulta y análisis de datos empresariales.">
        <title>Ejemplos | QueryBI AI</title>
        <link rel="icon" href="../../cliente/assets/imagenes/favicon.svg" type="image/svg+xml">
        <link rel="stylesheet" href="../../cliente/assets/css/estilos.css">
        <link rel="stylesheet" href="../../cliente/assets/css/aplicacion.css">
        <link rel="stylesheet" href="../../cliente/assets/css/consultas.css">
        <script src="../../cliente/assets/js/principal.js" defer></script>
        <script src="../../cliente/assets/js/graficos.js" defer></script>
        <script src="../../cliente/assets/js/ejemplos.js" defer></script>
    </head>
    <body>
        <noscript>
            <p class="aviso">Activa JavaScript para ver las tablas y gráficos de ejemplo.</p>
        </noscript>
        <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>
        <?php require __DIR__ . '/../compartido/navegacion.php'; ?>
        <script>
            window.QBI_EJEMPLO = <?= json_encode($datosEjemplo,
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
        </script>
            <main id="contenido" class="contenido-app">
                <span class="rotulo">Demostración / Tienda Demo</span>
                <a href="consultas.php">
                    Registrar una pregunta propia
                </a>
                <div class="cabecera-seccion">
                    <div>
                        <h1>Consultas de Tienda Demo</h1>
                        <p class="texto-secundario">Elige un escenario predefinido con datos sintéticos.</p>
                    </div>
                </div>
                <section class="tarjeta">
                    <h2>Pregunta del ejemplo</h2>
                    <?php if ($error !== ''): ?>
                        <p class="mensaje error" role="alert"><?= qbi_texto($error) ?></p>
                    <?php endif; ?>
                    <?php if ($fuenteDemo && $fuenteDemo['habilitada']): ?>
                        <form id="form-consulta" action="ejemplos.php" method="post">
                            <input type="hidden" name="token" value="<?= qbi_texto(qbi_token()) ?>">
                            <div class="campo">
                                <label for="ejemplo">Ejemplo de <?= qbi_texto($fuenteDemo['nombre']) ?></label>
                                <select id="ejemplo" name="ejemplo" required>
                                    <?php foreach ($ejemplos as $id => $ejemplo): ?>
                                        <option value="<?= qbi_texto($id) ?>"<?= $id === $clave ? ' selected' : '' ?>><?= qbi_texto($ejemplo['nombre']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="campo">
                                <label for="pregunta">Pregunta del ejemplo</label>
                                <textarea id="pregunta" readonly><?= qbi_texto($ejemplos[$clave]['pregunta']) ?></textarea>
                            </div>
                            <div class="acciones">
                                <?php if ($lecturaDisponible): ?>
                                    <button class="boton" type="submit" name="accion" value="ejecutar">Ejecutar en Tienda Demo</button>
                                <?php endif; ?>
                                <button id="boton-consultar" class="boton boton-secundario" type="submit" name="accion" value="preparado">Ver ejemplo preparado</button>
                            </div>
                        </form>
                        <?php if (!$lecturaDisponible): ?>
                            <p class="texto-secundario">La ejecución estará disponible al configurar la conexión de lectura del servidor.</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="aviso">Tienda Demo no está habilitada para tu empresa.</p>
                    <?php endif; ?>
                    <?php if ($registro): ?>
                        <p><a href="detalle-consulta.php?consulta=<?= (int) $registro['id'] ?>">Ver registro en el historial</a></p>
                        <?php if ($registro['mensaje_error']): ?>
                            <p class="mensaje error" role="alert"><?= qbi_texto($registro['mensaje_error']) ?></p>
                        <?php endif; ?>
                    <?php endif; ?>
                    <p id="estado-consulta" class="mensaje" role="status" hidden></p>
                </section>
                <section id="resultados" class="tarjeta espacio-superior" hidden>
                    <div class="resumen-resultado">
                        <div>
                            <span class="rotulo">Resultado / datos ficticios</span>
                            <h2 id="titulo-resultado"></h2>
                            <p id="total-resultado" class="importe"></p>
                        </div>
                        <?php if ($registro && !empty($resultado['filas'])): ?>
                            <form action="reportes.php" method="post">
                                <input type="hidden" name="token" value="<?= qbi_texto(qbi_token()) ?>">
                                <input type="hidden" name="accion" value="guardar">
                                <input type="hidden" name="consulta" value="<?= (int) $registro['id'] ?>">
                                <button id="guardar-reporte" class="boton boton-secundario" type="submit">Guardar reporte</button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <div class="opciones-resultado" role="tablist" aria-label="Presentación del resultado">
                        <button id="tab-tabla" role="tab" aria-selected="true" aria-controls="tabla" type="button">Tabla</button>
                        <button id="tab-grafico" role="tab" aria-selected="false" aria-controls="grafico" tabindex="-1" type="button">Gráfico</button>
                        <button id="tab-sql" role="tab" aria-selected="false" aria-controls="sql" tabindex="-1" type="button">SQL</button>
                    </div>
                    <section id="tabla" role="tabpanel" aria-labelledby="tab-tabla"></section>
                    <section id="grafico" class="grafico" role="tabpanel" aria-labelledby="tab-grafico" hidden></section>
                    <section id="sql" role="tabpanel" aria-labelledby="tab-sql" hidden>
                        <pre class="sql">
                            <code id="codigo-sql"></code>
                        </pre>
                        <p id="tipo-sql"></p>
                        <button id="copiar-sql" class="boton boton-secundario" type="button">Copiar SQL</button>
                    </section>
                    <p id="mensaje-sql" class="mensaje" role="status" hidden></p>
                </section>
            </main>
        </div>
        <footer class="pie">
            <?php require dirname(__DIR__) . '/compartido/pie-marca.php'; ?>
        </footer>
    </body>
</html>
