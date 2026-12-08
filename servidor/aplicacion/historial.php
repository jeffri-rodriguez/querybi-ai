<?php
require_once __DIR__ . '/../compartido/sesion.php';
require_once __DIR__ . '/../compartido/consultas.php';

qbi_requerir(['administrador', 'usuario']);
$ruta = 'servidor/aplicacion/historial.php';
qbi_consultas_permitir(['GET'], $ruta);

$estados = ['Todos', 'Pendiente', 'Completada', 'Sin resultados', 'Rechazada', 'Error',
    'Ejemplo listo', 'Ejemplo sin resultados'];
$buscar = is_string($_GET['buscar'] ?? '') ? trim($_GET['buscar'] ?? '') : '';
$estado = $_GET['estado'] ?? 'Todos';
$pagina = qbi_consultas_id($_GET['pagina'] ?? '1');
$largo = preg_match_all('/./us', $buscar);
if ((isset($_GET['buscar']) && !is_string($_GET['buscar'])) || $largo === false || $largo > 1000
    || !in_array($estado, $estados, true) || $pagina === null) {
    qbi_pagina_error(400, 'Filtros no válidos', 'Revisa los filtros del historial.', $ruta);
}

try {
    [$alcance, $parametros] = qbi_consultas_alcance();
    if ($buscar !== '') {
        $alcance .= " AND h.pregunta_usuario LIKE :buscar ESCAPE '!'";
        $parametros['buscar'] = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $buscar) . '%';
    }
    if ($estado !== 'Todos') {
        $alcance .= ' AND h.estado = :estado';
        $parametros['estado'] = match ($estado) {
            'Ejemplo listo' => 'Completada', 'Ejemplo sin resultados' => 'Sin resultados', default => $estado
        };
        if (in_array($estado, ['Ejemplo listo', 'Ejemplo sin resultados'], true)) {
            $alcance .= " AND h.tipo = 'ejemplo' AND h.estado_validacion = 'No aplica'";
        } elseif (in_array($estado, ['Completada', 'Sin resultados'], true)) {
            $alcance .= " AND (h.tipo <> 'ejemplo' OR h.estado_validacion <> 'No aplica')";
        }
    }
    $consulta = qbi_bd()->prepare("SELECT COUNT(*) $alcance");
    $consulta->execute($parametros);
    $total = (int) $consulta->fetchColumn();
    $limite = 25;
    $paginas = max(1, (int) ceil($total / $limite));
    $pagina = min($pagina, $paginas);
    $registros = qbi_consultas_listar($alcance, $parametros, $limite, ($pagina - 1) * $limite);
} catch (Throwable $error) {
    qbi_registrar_error_bd($error);
    qbi_pagina_error(503, 'Servicio no disponible', 'No se pudo cargar el historial.', 'servidor/aplicacion/panel.php');
}

$enlacePagina = static fn(int $n): string => 'historial.php?' . http_build_query([
    'buscar' => $buscar, 'estado' => $estado, 'pagina' => $n
]);
$leyenda = 'Consultas de tu cuenta';
$vacio = 'No hay registros para los filtros seleccionados.';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial | QueryBI AI</title>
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
            <h1>Historial</h1>
            <a href="consultas.php" class="boton">Nueva pregunta</a>
        </div>

        <section class="tarjeta">
            <form action="historial.php" method="get">
                <div class="dos-columnas">
                    <div class="campo">
                        <label for="buscar">Buscar por pregunta</label>
                        <input id="buscar" name="buscar" type="search" maxlength="1000" value="<?= qbi_texto($buscar) ?>">
                    </div>
                    <div class="campo">
                        <label for="filtro-estado">Estado</label>
                        <select id="filtro-estado" name="estado">
                            <?php foreach ($estados as $opcion): ?>
                                <option value="<?= qbi_texto($opcion) ?>"<?= $estado === $opcion ? ' selected' : '' ?>>
                                    <?= qbi_texto($opcion) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="acciones">
                    <button class="boton boton-secundario" type="submit">Filtrar</button>
                    <a href="historial.php">Limpiar filtros</a>
                </div>
            </form>

            <p role="status"><?= $total ?> <?= $total === 1 ? 'registro encontrado.' : 'registros encontrados.' ?></p>
            <?php require __DIR__ . '/../compartido/tabla-consultas.php'; ?>
            <?php if ($paginas > 1): ?>
                <nav class="acciones espacio-superior" aria-label="Páginas del historial">
                    <?php if ($pagina > 1): ?>
                        <a href="<?= qbi_texto($enlacePagina($pagina - 1)) ?>">Anterior</a>
                    <?php endif; ?>
                    <span>Página <?= $pagina ?> de <?= $paginas ?></span>
                    <?php if ($pagina < $paginas): ?>
                        <a href="<?= qbi_texto($enlacePagina($pagina + 1)) ?>">Siguiente</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </section>
    </main>
    </div>

    <footer class="pie">
        <?php require dirname(__DIR__) . '/compartido/pie-marca.php'; ?>
    </footer>
</body>
</html>
