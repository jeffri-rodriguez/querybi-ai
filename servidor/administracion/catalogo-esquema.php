<?php
require_once __DIR__ . '/../compartido/sesion.php';
require_once __DIR__ . '/../compartido/catalogo-esquema.php';

$vista = qbi_catalogo_preparar();
$fuente = $vista['fuente'];
$tipo = $vista['tipo'];
$id = $vista['id'];
$datos = $vista['datos'];
$nombreTipo = ['tabla' => 'tabla', 'campo' => 'campo', 'relacion' => 'relación'][$tipo];
$titulo = ($id === null ? 'Registrar ' : 'Editar ') . $nombreTipo;
$volver = 'esquema.php?fuente=' . (int) $fuente['id'];
$accion = 'catalogo-esquema.php?fuente=' . (int) $fuente['id'] . '&tipo=' . $tipo;
if ($id !== null) {
    $accion .= '&id=' . $id;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= qbi_texto($titulo) ?> | QueryBI AI</title>
    <link rel="icon" href="../../cliente/assets/imagenes/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../../cliente/assets/css/estilos.css">
    <link rel="stylesheet" href="../../cliente/assets/css/aplicacion.css">
    <link rel="stylesheet" href="../../cliente/assets/css/administracion.css">
    <script src="../../cliente/assets/js/principal.js" defer></script>
    <?php if ($tipo === 'relacion'): ?>
        <script src="../../cliente/assets/js/catalogo-esquema.js" defer></script>
    <?php endif; ?>
</head>
<body>
    <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>
    <?php require __DIR__ . '/../compartido/navegacion.php'; ?>

    <main id="contenido" class="contenido-app">
        <div class="cabecera-seccion">
            <h1><?= qbi_texto($titulo) ?></h1>
            <a href="<?= qbi_texto($volver) ?>">Volver al esquema</a>
        </div>
        <p class="texto-secundario">Fuente de datos <strong><?= qbi_texto($fuente['nombre']) ?></strong></p>
        <?php if ($vista['error'] !== ''): ?>
            <p class="mensaje error" role="alert"><?= qbi_texto($vista['error']) ?></p>
        <?php endif; ?>

        <form method="post" action="<?= qbi_texto($accion) ?>" class="tarjeta formulario-administracion espacio-superior">
            <input type="hidden" name="token" value="<?= qbi_texto(qbi_token()) ?>">
            <input type="hidden" name="revision" value="<?= qbi_texto($vista['revision']) ?>">
            <?php if ($tipo === 'campo'): ?>
                <?php if ($id === null): ?>
                    <div class="campo">
                        <label for="tabla-catalogo">Tabla</label>
                        <select id="tabla-catalogo" name="tabla_id" required>
                            <option value="">Selecciona una tabla</option>
                            <?php foreach ($vista['tablas'] as $tablaId => $tabla): ?>
                                <option value="<?= $tablaId ?>"<?= (string) $tablaId === $datos['tabla_id'] ? ' selected' : '' ?>><?= qbi_texto($tabla['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php else: ?>
                    <p>Tabla <strong><?= qbi_texto($vista['registro']['tabla']) ?></strong></p>
                <?php endif; ?>
            <?php endif; ?>

            <div class="campo">
                <label for="nombre-catalogo">Nombre de <?= $nombreTipo ?></label>
                <input id="nombre-catalogo" name="nombre" maxlength="64" value="<?= qbi_texto($datos['nombre']) ?>" required>
            </div>
            <?php if ($tipo === 'campo'): ?>
                <div class="campo">
                    <label for="tipo-catalogo">Tipo de dato</label>
                    <input id="tipo-catalogo" name="tipo" maxlength="100" value="<?= qbi_texto($datos['tipo']) ?>" placeholder="VARCHAR(100)" required>
                </div>
                <div class="campo">
                    <label><input type="checkbox" name="permite_nulos" value="1"<?= $datos['permite_nulos'] ? ' checked' : '' ?>> Permite valores nulos</label>
                    <label><input type="checkbox" name="es_clave_primaria" value="1"<?= $datos['es_clave_primaria'] ? ' checked' : '' ?>> Es clave primaria</label>
                </div>
            <?php endif; ?>

            <?php if ($tipo === 'relacion'): ?>
                <div class="campo">
                    <label for="cardinalidad-catalogo">Cardinalidad</label>
                    <select id="cardinalidad-catalogo" name="cardinalidad" required>
                        <option value="1:N"<?= $datos['cardinalidad'] === '1:N' ? ' selected' : '' ?>>Uno a muchos (1:N)</option>
                        <option value="1:1"<?= $datos['cardinalidad'] === '1:1' ? ' selected' : '' ?>>Uno a uno (1:1)</option>
                    </select>
                </div>
                <p class="texto-secundario">Selecciona el campo referenciado y su clave foránea. Si la relación es compuesta, agrega un par por cada campo en el orden de la clave.</p>
                <div id="pares-catalogo">
                    <?php for ($i = 0, $cantidad = max(1, count($datos['referencias']), count($datos['foraneas'])); $i < $cantidad; $i++): ?>
                        <fieldset class="tarjeta esquema-tabla espacio-superior" data-par>
                            <legend>Par de campos <?= $i + 1 ?></legend>
                            <div class="dos-columnas">
                                <?php foreach (['referencias' => 'Campo referenciado', 'foraneas' => 'Campo foráneo'] as $grupo => $etiqueta): ?>
                                    <?php $seleccion = qbi_catalogo_id($datos[$grupo][$i] ?? null); ?>
                                    <div class="campo">
                                        <label><?= $etiqueta ?>
                                            <select name="<?= $grupo ?>[]" required>
                                                <option value="">Selecciona un campo</option>
                                                <?php foreach ($vista['tablas'] as $tabla): ?>
                                                    <?php if (!$tabla['columnas']) continue; ?>
                                                    <optgroup label="<?= qbi_texto($tabla['nombre']) ?>">
                                                        <?php foreach ($tabla['columnas'] as $campoId => $campo): ?>
                                                            <option value="<?= $campoId ?>"<?= $campoId === $seleccion ? ' selected' : '' ?>><?= qbi_texto($campo['nombre']) ?></option>
                                                        <?php endforeach; ?>
                                                    </optgroup>
                                                <?php endforeach; ?>
                                            </select>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" class="boton boton-secundario" data-quitar-par hidden>Quitar par</button>
                        </fieldset>
                    <?php endfor; ?>
                </div>
                <button id="agregar-par" type="button" class="boton boton-secundario espacio-superior" hidden>Agregar par</button>
            <?php else: ?>
                <div class="campo">
                    <label for="descripcion-catalogo">Descripción (opcional)</label>
                    <textarea id="descripcion-catalogo" name="descripcion" maxlength="400"><?= qbi_texto($datos['descripcion']) ?></textarea>
                </div>
            <?php endif; ?>
            <?php if ($id === null): ?>
                <p class="texto-secundario">Al guardar, el registro queda disponible en el esquema. Autorízalo desde los permisos de la fuente.</p>
            <?php endif; ?>
            <div class="acciones">
                <button class="boton" type="submit">Guardar <?= $nombreTipo ?></button>
                <a href="<?= qbi_texto($volver) ?>">Cancelar</a>
            </div>
        </form>
    </main>
    </div>
    <footer class="pie">
        <?php require dirname(__DIR__) . '/compartido/pie-marca.php'; ?>
    </footer>
</body>
</html>
