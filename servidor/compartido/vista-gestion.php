<?php
if (!defined('QBI_SERVIDOR') || !isset($tipoGestion, $rutaGestion, $tituloGestion)
    || !in_array($tipoGestion, ['empresas', 'administradores', 'usuarios'], true)) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/gestion.php';

$vista = qbi_gestion_preparar($tipoGestion, $rutaGestion);
$base = qbi_url($rutaGestion);
$esEmpresa = $tipoGestion === 'empresas';
$esAdministrador = $tipoGestion === 'administradores';
$entidad = $esEmpresa ? 'empresa' : ($esAdministrador ? 'administrador' : 'usuario');
$accion = $vista['accion'];
$titulo = match ($accion) {
    'nuevo' => 'Registrar ' . $entidad,
    'editar' => 'Editar ' . $entidad,
    'detalle' => 'Detalle de ' . $entidad,
    default => $tituloGestion
};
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
</head>
<body>
    <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>
    <?php require __DIR__ . '/navegacion.php'; ?>

    <main id="contenido" class="contenido-app">
        <div class="cabecera-seccion">
            <div>
                <span class="rotulo">Gestión administrativa</span>
                <h1><?= qbi_texto($titulo) ?></h1>
                <?php if ($tipoGestion === 'usuarios'): ?>
                    <p class="texto-secundario"><?= qbi_texto(qbi_usuario()['empresa_nombre']) ?></p>
                <?php endif; ?>
            </div>
            <?php if ($accion === 'lista'): ?>
                <a class="boton" href="<?= qbi_texto($base . '?accion=nuevo') ?>">
                    Registrar <?= qbi_texto($entidad) ?>
                </a>
            <?php else: ?>
                <a href="<?= qbi_texto($base) ?>">Volver al listado</a>
            <?php endif; ?>
        </div>

        <?php if ($accion === 'lista'): ?>
            <section class="tarjeta" aria-label="Listado de registros">
                <form method="get" action="<?= qbi_texto($base) ?>">
                    <div class="dos-columnas">
                        <div class="campo">
                            <label for="buscar-registro">Buscar por nombre, correo<?= $esEmpresa ? ' o RUC' : '' ?></label>
                            <input id="buscar-registro" name="buscar" type="search" maxlength="100"
                                   value="<?= qbi_texto($vista['buscar']) ?>">
                        </div>
                        <div class="campo">
                            <label for="filtro-activo">Estado</label>
                            <select id="filtro-activo" name="estado">
                                <?php foreach (['todos' => 'Todos', 'activos' => 'Activos', 'inactivos' => 'Inactivos'] as $valor => $texto): ?>
                                    <option value="<?= $valor ?>"<?= $valor === $vista['estado'] ? ' selected' : '' ?>><?= $texto ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="acciones">
                        <button class="boton boton-secundario" type="submit">Filtrar</button>
                        <a href="<?= qbi_texto($base) ?>">Limpiar filtros</a>
                    </div>
                </form>
                <?php if (!$vista['registros']): ?>
                    <p>No hay registros que coincidan con este listado.</p>
                <?php else: ?>
                    <div class="tabla-contenedor espacio-superior">
                        <table>
                            <caption><?= qbi_texto($tituloGestion) ?> (<?= count($vista['registros']) ?>)</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Nombre</th>
                                    <th scope="col"><?= $esEmpresa ? 'Correo de contacto' : 'Correo' ?></th>
                                    <?php if ($esEmpresa || $esAdministrador): ?>
                                        <th scope="col"><?= $esEmpresa ? 'RUC' : 'Empresa' ?></th>
                                    <?php endif; ?>
                                    <th scope="col">Estado</th>
                                    <th scope="col">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vista['registros'] as $fila): ?>
                                    <?php $urlDetalle = $base . '?accion=detalle&id=' . (int) $fila['id']; ?>
                                    <tr>
                                        <td><?= qbi_texto($fila['nombre']) ?></td>
                                        <td><?= qbi_texto($fila['correo']) ?></td>
                                        <?php if ($esEmpresa || $esAdministrador): ?>
                                            <td><?= qbi_texto((string) ($esEmpresa ? $fila['ruc'] : $fila['empresa'])) ?></td>
                                        <?php endif; ?>
                                        <td><span class="<?= $fila['activo'] ? 'estado-activo' : 'estado-inactivo' ?>"><?= $fila['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                                        <td>
                                            <div class="acciones-tabla">
                                                <a href="<?= qbi_texto($urlDetalle) ?>">Ver detalle</a>
                                                <a href="<?= qbi_texto($base . '?accion=editar&id=' . (int) $fila['id']) ?>">Editar</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php elseif ($accion === 'detalle'): ?>
            <?php $datos = $vista['datos']; ?>
            <?php if ($vista['guardado']): ?>
                <p class="mensaje" role="status">Registro guardado correctamente.</p>
            <?php endif; ?>
            <section class="tarjeta">
                <h2><?= qbi_texto($datos['nombre']) ?></h2>
                <dl class="detalle-fuente">
                    <dt><?= $esEmpresa ? 'Correo de contacto' : 'Correo' ?></dt>
                    <dd><?= qbi_texto($datos['correo']) ?></dd>
                    <?php if ($esEmpresa): ?>
                        <dt>RUC</dt><dd><?= qbi_texto((string) $datos['ruc']) ?></dd>
                    <?php else: ?>
                        <dt>Rol</dt><dd><?= $esAdministrador ? 'Administrador' : 'Usuario' ?></dd>
                        <dt>Empresa</dt><dd><?= qbi_texto($datos['empresa']) ?></dd>
                        <dt>Estado de la empresa</dt><dd><?= qbi_texto($datos['estado_empresa']) ?></dd>
                    <?php endif; ?>
                    <dt>Estado del registro</dt><dd><?= $datos['activo'] ? 'Activo' : 'Inactivo' ?></dd>
                </dl>
                <a class="boton" href="<?= qbi_texto($base . '?accion=editar&id=' . (int) $datos['id']) ?>">Editar</a>
            </section>
        <?php else: ?>
            <?php
            $datos = $vista['datos'];
            $nuevaCuenta = !$esEmpresa && $accion === 'nuevo';
            $elegirEmpresa = $esAdministrador && $nuevaCuenta;
            $sinEmpresas = $elegirEmpresa && !$vista['empresas'];
            $accionFormulario = $base . '?accion=' . $accion
                . ($vista['id'] === null ? '' : '&id=' . $vista['id']);
            ?>
            <section class="tarjeta formulario-administracion">
                <?php if ($vista['error'] !== ''): ?>
                    <p class="mensaje error" role="alert"><?= qbi_texto($vista['error']) ?></p>
                <?php endif; ?>
                <?php if ($sinEmpresas): ?>
                    <p>Registra una empresa para asignarle un administrador.</p>
                    <a class="boton" href="empresas.php?accion=nuevo">Registrar empresa</a>
                <?php else: ?>
                    <form method="post" action="<?= qbi_texto($accionFormulario) ?>">
                        <input type="hidden" name="token" value="<?= qbi_texto(qbi_token()) ?>">
                        <div class="campo">
                            <label for="nombre-registro">Nombre</label>
                            <input id="nombre-registro" name="nombre" minlength="2" maxlength="80" required
                                   value="<?= qbi_texto($datos['nombre']) ?>">
                        </div>
                        <div class="campo">
                            <label for="correo-registro"><?= $esEmpresa ? 'Correo de contacto' : 'Correo' ?></label>
                            <input id="correo-registro" name="correo" type="email" maxlength="120" required
                                   value="<?= qbi_texto($datos['correo']) ?>">
                        </div>
                        <?php if ($esEmpresa): ?>
                            <div class="campo">
                                <label for="ruc-registro">RUC</label>
                                <input id="ruc-registro" name="ruc" inputmode="numeric" pattern="[0-9]{11}"
                                       maxlength="11" required aria-describedby="ayuda-ruc"
                                       value="<?= qbi_texto((string) $datos['ruc']) ?>">
                                <small id="ayuda-ruc">11 dígitos.</small>
                            </div>
                        <?php elseif ($elegirEmpresa): ?>
                            <div class="campo">
                                <label for="empresa-registro">Empresa</label>
                                <select id="empresa-registro" name="empresa_id" required>
                                    <option value="">Seleccionar empresa</option>
                                    <?php foreach ($vista['empresas'] as $empresa): ?>
                                        <option value="<?= (int) $empresa['id'] ?>"<?= (string) $empresa['id'] === (string) $datos['empresa_id'] ? ' selected' : '' ?>>
                                            <?= qbi_texto($empresa['nombre']) ?><?= $empresa['activo'] ? '' : ' (inactiva)' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php elseif ($esAdministrador): ?>
                            <p>Empresa asignada: <strong><?= qbi_texto($vista['actual']['empresa']) ?></strong></p>
                        <?php endif; ?>
                        <?php if ($nuevaCuenta): ?>
                            <div class="campo">
                                <label for="clave-registro">Contraseña inicial</label>
                                <input id="clave-registro" name="clave" type="password" autocomplete="new-password"
                                       minlength="8" maxlength="72" required aria-describedby="ayuda-clave">
                                <small id="ayuda-clave">Al menos 8 caracteres.</small>
                            </div>
                        <?php endif; ?>
                        <p>
                            <label>
                                <input name="activo" type="checkbox" value="1"<?= $datos['activo'] ? ' checked' : '' ?>>
                                <?= $esEmpresa ? 'Empresa activa' : 'Cuenta habilitada para ingresar' ?>
                            </label>
                        </p>
                        <div class="acciones">
                            <button class="boton" type="submit">Guardar registro</button>
                            <a href="<?= qbi_texto($base) ?>">Cancelar</a>
                        </div>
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
