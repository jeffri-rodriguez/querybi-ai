<?php
require_once __DIR__ . '/../compartido/sesion.php';
require_once dirname(__DIR__, 2) . '/logica-negocio/reportes.php';
require_once __DIR__ . '/../compartido/csv-reportes.php';

const QBI_REPORTES_RUTA = 'presentacion/aplicacion/reportes.php';

qbi_requerir(['administrador', 'usuario']);
qbi_consultas_permitir(['GET', 'POST'], QBI_REPORTES_RUTA);
$mensaje = '';
$errorFormulario = '';
$reporte = null;
$modo = $_GET['accion'] ?? 'ver';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $accion = $_POST['accion'] ?? '';
        $campoId = $accion === 'guardar' ? 'consulta' : 'reporte';
        $id = qbi_consultas_id($_POST[$campoId] ?? null);
        if ($id === null || !in_array($accion, ['guardar', 'editar', 'eliminar'], true)) {
            throw new DomainException('La acción solicitada no es válida.', 400);
        }
        if ($accion === 'guardar') {
            $id = qbi_reportes_guardar($id);
            $_SESSION['reporte_mensaje'] = 'El reporte está guardado.';
            qbi_redirigir(QBI_REPORTES_RUTA . '?reporte=' . $id);
        }
        if ($accion === 'eliminar') {
            qbi_reportes_eliminar($id);
            $_SESSION['reporte_mensaje'] = 'Reporte eliminado.';
            qbi_redirigir(QBI_REPORTES_RUTA);
        }

        $reporte = qbi_reportes_abrir($id);
        $modo = 'editar';
        $reporte['titulo'] = is_string($_POST['titulo'] ?? null) ? trim($_POST['titulo']) : '';
        $reporte['descripcion'] = is_string($_POST['descripcion'] ?? null) ? trim($_POST['descripcion']) : '';
        $largo = preg_match_all('/./us', $reporte['titulo']);
        if ($largo < 2 || $largo > 150 || str_contains($reporte['titulo'], "\0")) {
            $errorFormulario = 'Escribe un título de entre 2 y 150 caracteres.';
        } elseif ((isset($_POST['descripcion']) && !is_string($_POST['descripcion']))
            || strlen($reporte['descripcion']) > 65535 || !preg_match('//u', $reporte['descripcion'])
            || str_contains($reporte['descripcion'], "\0")) {
            $errorFormulario = 'Revisa el texto de la descripción.';
        } else {
            qbi_reportes_editar($id, $reporte['titulo'], $reporte['descripcion']);
            $_SESSION['reporte_mensaje'] = 'Reporte actualizado.';
            qbi_redirigir(QBI_REPORTES_RUTA . '?reporte=' . $id);
        }
        http_response_code(422);
    } else {
        if (array_key_exists('descargar', $_GET)) {
            $id = qbi_consultas_id($_GET['descargar']);
            if ($id === null) {
                throw new DomainException('El identificador de descarga no es válido.', 400);
            }
            qbi_reportes_csv(qbi_reportes_abrir($id));
        }
        if (!in_array($modo, ['ver', 'editar', 'confirmar'], true)) {
            throw new DomainException('La acción solicitada no es válida.', 400);
        }
        if ($modo !== 'ver' || array_key_exists('reporte', $_GET)) {
            $id = qbi_consultas_id($_GET['reporte'] ?? null);
            if ($id === null) {
                throw new DomainException('El identificador del reporte no es válido.', 400);
            }
            $reporte = qbi_reportes_abrir($id);
        }
        $mensaje = (string) ($_SESSION['reporte_mensaje'] ?? '');
        unset($_SESSION['reporte_mensaje']);
    }
    $listado = $modo === 'ver' ? qbi_reportes_listar() : [];
    if ($listado && $reporte === null) {
        $reporte = qbi_reportes_abrir((int) $listado[0]['id']);
    }
} catch (DomainException $error) {
    qbi_pagina_error($error->getCode(), 'No se pudo abrir el reporte', $error->getMessage(), QBI_REPORTES_RUTA);
} catch (Throwable $error) {
    qbi_registrar_error_bd($error);
    qbi_pagina_error(503, 'Servicio no disponible', 'No se pudo consultar o guardar el reporte.', QBI_REPORTES_RUTA);
}

$idReporte = (int) ($reporte['id'] ?? 0);
$unidad = match ($reporte['columnas'][1] ?? '') {
    'Ventas (S/)' => 'soles',
    'Unidades' => 'unidades',
    default => null
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes | QueryBI AI</title>
    <link rel="icon" href="../assets/imagenes/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/estilos.css">
    <link rel="stylesheet" href="../assets/css/aplicacion.css">
    <link rel="stylesheet" href="../assets/css/consultas.css">
    <script src="../assets/js/principal.js" defer></script>
    <?php if ($modo === 'ver' && $reporte && $unidad !== null): ?>
        <script src="../assets/js/graficos.js" defer></script>
        <script src="../assets/js/reportes.js" defer></script>
    <?php endif; ?>
</head>
<body>
    <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>
    <?php require __DIR__ . '/../compartido/navegacion.php'; ?>

    <main id="contenido" class="contenido-app">
        <div class="cabecera-seccion">
            <h1><?= match ($modo) {
                'editar' => 'Editar reporte', 'confirmar' => 'Eliminar reporte', default => 'Reportes'
            } ?></h1>
            <a href="ejemplos.php">Explorar consultas de Tienda Demo</a>
        </div>

        <?php if ($mensaje !== ''): ?>
            <p class="mensaje" role="status"><?= qbi_texto($mensaje) ?></p>
        <?php endif; ?>

        <?php if ($modo === 'editar'): ?>
            <section class="tarjeta">
                <?php if ($errorFormulario !== ''): ?>
                    <p class="mensaje error" role="alert"><?= qbi_texto($errorFormulario) ?></p>
                <?php endif; ?>
                <form action="reportes.php" method="post">
                    <input type="hidden" name="token" value="<?= qbi_texto(qbi_token()) ?>">
                    <input type="hidden" name="accion" value="editar">
                    <input type="hidden" name="reporte" value="<?= $idReporte ?>">
                    <div class="campo">
                        <label for="titulo-reporte">Título</label>
                        <input id="titulo-reporte" name="titulo" minlength="2" maxlength="150" required
                               value="<?= qbi_texto($reporte['titulo']) ?>">
                    </div>
                    <div class="campo">
                        <label for="descripcion-reporte">Descripción (opcional)</label>
                        <textarea id="descripcion-reporte" name="descripcion"><?= qbi_texto($reporte['descripcion'] ?? '') ?></textarea>
                    </div>
                    <div class="acciones">
                        <button class="boton" type="submit">Guardar cambios</button>
                        <a href="reportes.php?reporte=<?= $idReporte ?>">Cancelar</a>
                    </div>
                </form>
            </section>
        <?php elseif ($modo === 'confirmar'): ?>
            <section class="tarjeta">
                <p class="pregunta-registrada">Se eliminará <strong><?= qbi_texto($reporte['titulo']) ?></strong>. La consulta y sus filas guardadas seguirán disponibles.</p>
                <form action="reportes.php" method="post" class="acciones">
                    <input type="hidden" name="token" value="<?= qbi_texto(qbi_token()) ?>">
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="reporte" value="<?= $idReporte ?>">
                    <button class="boton" type="submit">Eliminar reporte</button>
                    <a href="reportes.php?reporte=<?= $idReporte ?>">Cancelar</a>
                </form>
            </section>
        <?php elseif (!$listado): ?>
            <p>Todavía no tienes reportes. Abre un resultado de Tienda Demo para guardar el primero.</p>
        <?php else: ?>
            <section class="tarjeta">
                <div class="tabla-contenedor">
                    <table>
                        <caption>Reportes guardados</caption>
                        <thead><tr><th scope="col">Reporte</th><th scope="col">Fuente</th><th scope="col">Fecha</th></tr></thead>
                        <tbody>
                            <?php foreach ($listado as $item): ?>
                                <tr>
                                    <td><a href="reportes.php?reporte=<?= (int) $item['id'] ?>"<?= (int) $item['id'] === $idReporte ? ' aria-current="true"' : '' ?>>
                                        <?= qbi_texto($item['titulo']) ?>
                                    </a></td>
                                    <td><?= qbi_texto($item['fuente']) ?></td>
                                    <td><?= qbi_consultas_fecha($item['creacion']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="tarjeta espacio-superior" id="vista-previa">
                <h2 id="titulo-reporte" class="pregunta-registrada"><?= qbi_texto($reporte['titulo']) ?></h2>
                <?php if ($reporte['descripcion'] !== null): ?>
                    <p class="pregunta-registrada"><?= qbi_texto($reporte['descripcion']) ?></p>
                <?php endif; ?>
                <p class="texto-secundario">
                    <?= $reporte['estado_validacion'] === 'No aplica' ? 'Ejemplo preparado' : 'Resultado de lectura' ?>
                    · <?= qbi_texto($reporte['fuente']) ?>
                </p>
                <?php if ($reporte['truncado']): ?>
                    <p class="aviso">El reporte incluye las filas guardadas hasta el límite de la consulta.</p>
                <?php endif; ?>
                <div class="acciones">
                    <a id="descargar-reporte" href="reportes.php?descargar=<?= $idReporte ?>" class="boton">Descargar CSV</a>
                    <a href="reportes.php?accion=editar&amp;reporte=<?= $idReporte ?>">Editar</a>
                    <a href="reportes.php?accion=confirmar&amp;reporte=<?= $idReporte ?>">Eliminar</a>
                    <a href="detalle-consulta.php?consulta=<?= (int) $reporte['consulta_id'] ?>">Ver consulta</a>
                </div>
                <div class="tabla-contenedor espacio-superior" id="tabla-reporte">
                    <table>
                        <caption>Filas guardadas</caption>
                        <thead><tr>
                            <?php foreach ($reporte['columnas'] as $columna): ?>
                                <th scope="col"><?= qbi_texto((string) $columna) ?></th>
                            <?php endforeach; ?>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($reporte['filas'] as $fila): ?>
                                <tr>
                                    <?php foreach ($fila as $celda): ?>
                                        <td><?= qbi_texto((string) $celda) ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($unidad !== null): ?>
                    <div id="grafico-reporte" class="grafico"></div>
                    <script>
                        window.QBI_REPORTE = <?= json_encode(['filas' => $reporte['filas'], 'unidad' => $unidad],
                            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
                    </script>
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
