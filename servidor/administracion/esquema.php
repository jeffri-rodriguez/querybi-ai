<?php
require_once __DIR__ . '/../compartido/sesion.php';
require_once __DIR__ . '/../compartido/esquema.php';

$vista = qbi_esquema_preparar();
$fuente = $vista['fuente'];
$editable = $fuente && $fuente['habilitada'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Esquema y permisos | QueryBI AI</title>
    <link rel="icon" href="../../cliente/assets/imagenes/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../../cliente/assets/css/estilos.css">
    <link rel="stylesheet" href="../../cliente/assets/css/aplicacion.css">
    <link rel="stylesheet" href="../../cliente/assets/css/administracion.css">
    <script src="../../cliente/assets/js/principal.js" defer></script>
    <script src="../../cliente/assets/js/esquema.js" defer></script>
</head>
<body>
    <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>
    <?php require __DIR__ . '/../compartido/navegacion.php'; ?>

    <main id="contenido" class="contenido-app">
        <div class="cabecera-seccion">
            <h1>Esquema y permisos</h1>
            <a href="fuentes.php">Volver a fuentes</a>
        </div>

        <?php if ($vista['fuentes']): ?>
            <form action="esquema.php" method="get" class="tarjeta">
                <div class="campo">
                    <label for="fuente-esquema">Fuente de datos</label>
                    <select id="fuente-esquema" name="fuente" required>
                        <?php foreach ($vista['fuentes'] as $opcion): ?>
                            <option value="<?= (int) $opcion['id'] ?>"<?= (int) $opcion['id'] === (int) ($fuente['id'] ?? 0) ? ' selected' : '' ?>>
                                <?= qbi_texto($opcion['nombre']) ?><?= $opcion['habilitada'] ? '' : ' (deshabilitada)' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="boton boton-secundario" type="submit">Ver esquema</button>
            </form>
        <?php else: ?>
            <p>No hay fuentes registradas para tu empresa. <a href="configurar-fuente.php">Registrar una fuente</a></p>
        <?php endif; ?>

        <?php if ($vista['error'] !== ''): ?>
            <p class="mensaje error" role="alert"><?= qbi_texto($vista['error']) ?></p>
        <?php elseif ($vista['guardado']): ?>
            <p class="mensaje" role="status">Permisos guardados para esta fuente.</p>
        <?php elseif ($vista['catalogo_guardado']): ?>
            <p class="mensaje" role="status">Catálogo actualizado para esta fuente.</p>
        <?php endif; ?>

        <?php if ($fuente): ?>
            <section class="espacio-superior">
                <h2><?= qbi_texto($fuente['nombre']) ?></h2>
                <?php if ($editable): ?>
                    <?php
                    $catalogo = 'catalogo-esquema.php?fuente=' . (int) $fuente['id'];
                    $cantidadCampos = array_sum(array_map(static fn(array $tabla): int => count($tabla['columnas']), $vista['esquema']['tablas']));
                    ?>
                    <div class="acciones">
                        <a class="boton boton-secundario" href="<?= $catalogo ?>&amp;tipo=tabla">Registrar tabla</a>
                        <?php if ($vista['esquema']['tablas']): ?>
                            <a class="boton boton-secundario" href="<?= $catalogo ?>&amp;tipo=campo">Registrar campo</a>
                        <?php endif; ?>
                        <?php if ($cantidadCampos >= 2): ?>
                            <a class="boton boton-secundario" href="<?= $catalogo ?>&amp;tipo=relacion">Registrar relación</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <p class="aviso">La fuente está deshabilitada. <a href="configurar-fuente.php?id=<?= (int) $fuente['id'] ?>">Habilita la fuente</a> para editar su catálogo y sus permisos.</p>
                <?php endif; ?>

                <?php if (!$vista['esquema']['tablas']): ?>
                    <p class="espacio-superior">Esta fuente todavía no tiene un esquema registrado.</p>
                <?php else: ?>
                    <?php $autorizado = $vista['autorizado']; ?>
                    <p class="texto-secundario">
                        Deshabilitar una tabla conserva la selección de sus campos. Para autorizar una relación,
                        deben estar habilitados la relación y todos sus campos.
                    </p>
                    <?php if ($editable): ?>
                        <noscript><p class="aviso">Activa JavaScript para guardar los permisos del esquema.</p></noscript>
                    <?php endif; ?>
                    <form id="permisos-esquema" method="post" action="esquema.php?fuente=<?= (int) $fuente['id'] ?>">
                        <input type="hidden" name="token" value="<?= qbi_texto(qbi_token()) ?>">
                        <input type="hidden" name="revision" value="<?= qbi_texto($vista['revision']) ?>">
                        <input type="hidden" name="seleccion" value="">
                        <div class="dos-columnas">
                            <?php foreach ($vista['esquema']['tablas'] as $tablaId => $tabla): ?>
                                <fieldset class="tarjeta esquema-tabla"<?= $editable ? '' : ' disabled' ?>>
                                    <legend><?= qbi_texto($tabla['nombre']) ?></legend>
                                    <?php if ($editable): ?>
                                        <p class="acciones-tabla"><a href="<?= $catalogo ?>&amp;tipo=tabla&amp;id=<?= $tablaId ?>">Editar tabla</a></p>
                                    <?php endif; ?>
                                    <?php if ($tabla['descripcion'] !== ''): ?>
                                        <p class="texto-secundario"><?= qbi_texto($tabla['descripcion']) ?></p>
                                    <?php endif; ?>
                                    <label>
                                        <input type="checkbox" data-permiso="tablas" value="<?= $tablaId ?>"<?= $tabla['habilitada'] ? ' checked' : '' ?>>
                                        Habilitar tabla
                                    </label>

                                    <?php if ($tabla['columnas']): ?>
                                        <ul class="lista-permisos">
                                            <?php foreach ($tabla['columnas'] as $columnaId => $columna): ?>
                                                <li>
                                                    <label>
                                                        <input type="checkbox" data-permiso="columnas" data-tabla="<?= $tablaId ?>"
                                                               value="<?= $columnaId ?>"<?= $columna['habilitada'] ? ' checked' : '' ?><?= $tabla['habilitada'] ? '' : ' disabled' ?>>
                                                        <?= qbi_texto($columna['nombre']) ?> <small><?= qbi_texto($columna['tipo']) ?></small>
                                                    </label>
                                                    <?php if ($columna['descripcion'] !== ''): ?>
                                                        <small class="descripcion-campo"><?= qbi_texto($columna['descripcion']) ?></small>
                                                    <?php endif; ?>
                                                    <?php if ($editable): ?>
                                                        <small class="descripcion-campo"><a href="<?= $catalogo ?>&amp;tipo=campo&amp;id=<?= $columnaId ?>" aria-label="Editar campo <?= qbi_texto($columna['nombre']) ?>">Editar campo</a></small>
                                                    <?php endif; ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <p>Sin campos registrados.</p>
                                    <?php endif; ?>
                                </fieldset>
                            <?php endforeach; ?>
                        </div>

                        <fieldset class="tarjeta esquema-tabla espacio-superior"<?= $editable ? '' : ' disabled' ?>>
                            <legend>Relaciones</legend>
                            <?php if (!$vista['esquema']['relaciones']): ?>
                                <p>Sin relaciones registradas.</p>
                            <?php else: ?>
                                <ul class="lista-permisos">
                                    <?php foreach ($vista['esquema']['relaciones'] as $relacionId => $relacion): ?>
                                        <?php
                                        $extremos = [];
                                        foreach ($relacion['partes'] as $parte) {
                                            $extremos[] = $parte['referencia_id'];
                                            $extremos[] = $parte['foranea_id'];
                                        }
                                        ?>
                                        <li>
                                            <label>
                                                <input type="checkbox" data-permiso="relaciones" value="<?= $relacionId ?>"
                                                       data-extremos="<?= qbi_texto(implode(' ', $extremos)) ?>"<?= $relacion['habilitada'] ? ' checked' : '' ?>>
                                                <?= qbi_texto($relacion['nombre']) ?> <small><?= qbi_texto($relacion['cardinalidad']) ?></small>
                                            </label>
                                            <small id="relacion-estado-<?= $relacionId ?>"><?= isset($autorizado['relaciones'][$relacionId]) ? 'Autorizada' : 'Sin autorización' ?></small>
                                            <?php if ($editable): ?>
                                                <small class="descripcion-campo"><a href="<?= $catalogo ?>&amp;tipo=relacion&amp;id=<?= $relacionId ?>" aria-label="Editar relación <?= qbi_texto($relacion['nombre']) ?>">Editar relación</a></small>
                                            <?php endif; ?>
                                            <ul class="lista-relaciones">
                                                <?php foreach ($relacion['partes'] as $parte): ?>
                                                    <li><?= qbi_texto($parte['referencia']) ?> → <?= qbi_texto($parte['foranea']) ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </fieldset>

                        <p id="resumen-esquema" role="status">
                            <?= count($autorizado['tablas']) ?> tablas, <?= count($autorizado['columnas']) ?> campos y
                            <?= count($autorizado['relaciones']) ?> relaciones autorizados.
                        </p>
                        <?php if ($editable): ?>
                            <div class="acciones">
                                <button id="esquema-guardar" class="boton" type="submit" disabled>Guardar permisos</button>
                                <button id="esquema-descartar" class="boton boton-secundario" type="button" disabled>Descartar cambios</button>
                            </div>
                        <?php endif; ?>
                    </form>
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
