<?php

use App\Services\ValidadorSqlService;

require getcwd() . '/vendor/autoload.php';

$contexto = [
    'motor' => 'MariaDB',
    'tablas' => array_map(fn ($tabla, $campos) => ['nombre' => $tabla, 'columnas' => array_map(fn ($nombre) => ['nombre' => $nombre], $campos)],
        ['ventas', 'clientes', 'productos', 'detalle_ventas', 'pedidos', 'sucursales'], [
            ['id', 'fecha_venta', 'total_importe', 'cliente_id'], ['id', 'ciudad', 'nombre'], ['id', 'nombre_producto'],
            ['venta_id', 'producto_id', 'cantidad'], ['sucursal_id', 'empresa_id', 'importe'], ['id', 'empresa_id', 'ciudad'],
        ]),
    'relaciones' => [],
];
$par = fn ($tabla, $columna, $tablaForanea, $columnaForanea) => [
    'referencia' => ['tabla' => $tabla, 'columna' => $columna],
    'foranea' => ['tabla' => $tablaForanea, 'columna' => $columnaForanea],
];
$contexto['relaciones'] = [
    ['pares' => [$par('clientes', 'id', 'ventas', 'cliente_id')]],
    ['pares' => [$par('ventas', 'id', 'detalle_ventas', 'venta_id')]],
    ['pares' => [$par('productos', 'id', 'detalle_ventas', 'producto_id')]],
    ['pares' => [$par('sucursales', 'id', 'pedidos', 'sucursal_id'), $par('sucursales', 'empresa_id', 'pedidos', 'empresa_id')]],
];
$validas = [
    "SELECT SUM(total_importe) AS total_vendido FROM ventas WHERE fecha_venta >= '2025-01-01' AND fecha_venta < '2025-04-01';",
    "SELECT DATE_FORMAT(fecha_venta, '%Y-%m') AS mes, SUM(total_importe) AS total FROM ventas GROUP BY DATE_FORMAT(fecha_venta, '%Y-%m') HAVING SUM(total_importe) > 100 ORDER BY mes",
    'SELECT c.ciudad, SUM(v.total_importe) AS total FROM clientes c JOIN ventas v ON c.id = v.cliente_id GROUP BY c.ciudad ORDER BY total DESC',
    'SELECT p.nombre_producto, SUM(d.cantidad) AS unidades FROM productos AS p INNER JOIN detalle_ventas AS d ON d.producto_id = p.id JOIN ventas v ON d.venta_id = v.id GROUP BY p.id, p.nombre_producto ORDER BY unidades DESC LIMIT 5',
    'SELECT COUNT(*) FROM ventas',
    'SELECT COUNT(DISTINCT cliente_id) FROM ventas',
    'SELECT DISTINCT ciudad FROM clientes ORDER BY ciudad LIMIT 10 OFFSET 2',
    'SELECT DISTINCT ciudad FROM clientes ORDER BY ciudad LIMIT 2, 10',
    "SELECT CASE WHEN total_importe >= 100 THEN 'alto' ELSE 'bajo' END AS nivel FROM ventas",
    "SELECT `fecha_venta`, ROUND(total_importe / 100, 2) AS porcentaje FROM `ventas` WHERE fecha_venta IN ('2025-01-01', '2025-02-01') AND total_importe IS NOT NULL",
    'SELECT DATE(fecha_venta) FROM ventas WHERE fecha_venta >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)',
    "SELECT id FROM clientes WHERE nombre LIKE 'O''Brien%' AND NOT (id BETWEEN 1 AND 3)",
    "SELECT id FROM clientes WHERE nombre = 'texto; -- /* # DROP TABLE clientes'",
    'SELECT s.ciudad, SUM(p.importe) AS total FROM pedidos p LEFT OUTER JOIN sucursales s ON (p.empresa_id = s.empresa_id AND s.id = p.sucursal_id) GROUP BY s.ciudad',
    'SELECT COUNT(p.importe) FROM sucursales s JOIN pedidos p ON s.id = p.sucursal_id AND p.empresa_id = s.empresa_id',
    'SELECT ID FROM ventas ORDER BY 1',
];
$rechazadas = [
    'DROP TABLE ventas', 'UPDATE ventas SET total_importe = 0', 'DELETE FROM ventas', 'INSERT INTO ventas VALUES (1)',
    'SHOW DATABASES', 'CALL ventas()', 'SELECT id FROM ventas; DROP TABLE ventas',
    'SELECT id FROM ventas -- comentario', 'SELECT id FROM ventas # comentario', 'SELECT /*!50000 id */ FROM ventas',
    'SELECT id FROM ventas INTO OUTFILE \'salida.txt\'', 'SELECT id FROM ventas FOR UPDATE',
    'SELECT id FROM ventas LOCK IN SHARE MODE', 'SELECT id FROM otra_bd.ventas', 'SELECT id FROM `otra_bd`.`ventas`',
    'SELECT id FROM usuarios', 'SELECT password FROM clientes', 'SELECT id FROM clientes WHERE password = \'x\'',
    'SELECT id FROM clientes GROUP BY password', 'SELECT id FROM clientes HAVING password IS NOT NULL',
    'SELECT id FROM clientes ORDER BY password', 'SELECT LOWER(password) FROM clientes',
    'SELECT * FROM ventas', 'SELECT v.* FROM ventas v', 'SELECT COUNT(v.*) FROM ventas v',
    'SELECT id FROM ventas UNION SELECT id FROM clientes', 'SELECT (SELECT id FROM clientes) FROM ventas',
    'SELECT id FROM ventas WHERE id IN (SELECT id FROM clientes)', 'WITH x AS (SELECT id FROM ventas) SELECT id FROM x',
    'SELECT LOAD_FILE(\'/archivo\') FROM ventas', 'SELECT SLEEP(10) FROM ventas', 'SELECT BENCHMARK(100, 1) FROM ventas',
    'SELECT GET_LOCK(\'x\', 2) FROM ventas', 'SELECT DATABASE() FROM ventas', 'SELECT CURRENT_USER FROM ventas',
    'SELECT @@version FROM ventas', 'SELECT @a := id FROM ventas', 'SELECT ventas.id FROM ventas v',
    'SELECT mydb.SUM(total_importe) FROM ventas', 'SELECT `SUM`(total_importe) FROM ventas', 'SELECT SUM (total_importe) FROM ventas',
    'SELECT id FROM ventas v JOIN clientes c ON v.cliente_id = c.id',
    'SELECT v.id FROM ventas v JOIN clientes c ON v.id = c.id',
    'SELECT v.id FROM ventas v JOIN clientes c ON v.cliente_id = c.id OR v.id = c.id',
    'SELECT v.id FROM ventas v JOIN clientes c ON v.cliente_id = c.id AND c.id = c.id',
    'SELECT v.id FROM ventas v CROSS JOIN clientes c', 'SELECT v.id FROM ventas v NATURAL JOIN clientes c',
    'SELECT v.id FROM ventas v, clientes c', 'SELECT v.id FROM ventas v JOIN clientes c USING (id)',
    'SELECT v.id FROM ventas v JOIN clientes V ON v.cliente_id = V.id',
    'SELECT p.importe FROM pedidos p JOIN sucursales s ON p.sucursal_id = s.id',
    'SELECT p.importe FROM pedidos p JOIN sucursales s ON p.sucursal_id = s.id AND p.empresa_id = s.id',
    'SELECT DATE_FORMAT(fecha_venta, \'%Y-%m\') AS mes FROM ventas GROUP BY mes',
    'SELECT SUM(total_importe) AS total FROM ventas HAVING total > 100',
    'SELECT SUM(total_importe) AS total FROM ventas ORDER BY ABS(total)',
    'SELECT id AS x, total_importe AS x FROM ventas',
    'SELECT DISTINCTROW password FROM clientes', 'SELECT SQL_NO_CACHE password FROM clientes',
    'SELECT 1password FROM clientes', 'SELECT 0x41 FROM ventas',
    'SELECT "id" FROM ventas', "SELECT id FROM clientes WHERE nombre = 'O\\'Brien'",
    'SELECT id FROM ventas LIMIT -1', 'SELECT id FROM ventas LIMIT 1.5', 'SELECT SUM(total_importe FROM ventas',
    'SELECT id FROM ventas WHERE', 'SELECT COUNT() FROM ventas', 'SELECT 1', 'SELECT id FROM ventas ORDER BY id; SELECT 1',
];
$validador = new ValidadorSqlService();
foreach ($validas as $sql) {
    try {
        $validador->validar($sql, $contexto);
    } catch (DomainException $error) {
        throw new RuntimeException('Consulta de lectura rechazada: ' . $sql . ' | ' . $error->getMessage());
    }
}
foreach ($rechazadas as $sql) {
    try {
        $validador->validar($sql, $contexto);
        throw new RuntimeException('Consulta insegura o incompatible aceptada: ' . $sql);
    } catch (DomainException) {
        // La política debe rechazar la consulta de forma controlada.
    }
}
$limites = [
    'SELECT id FROM ventas ORDER BY id' => 'SELECT id FROM ventas ORDER BY id LIMIT 101',
    "SELECT id FROM clientes WHERE nombre = 'LIMIT 5; texto' ; " => "SELECT id FROM clientes WHERE nombre = 'LIMIT 5; texto' LIMIT 101",
    'SELECT id FROM ventas LIMIT 5;' => 'SELECT id FROM ventas LIMIT 5',
    'SELECT id FROM ventas LIMIT 0' => 'SELECT id FROM ventas LIMIT 0',
    'SELECT id FROM ventas LIMIT 500 OFFSET 10' => 'SELECT id FROM ventas LIMIT 101 OFFSET 10',
    'SELECT id FROM ventas LIMIT 10, 500;' => 'SELECT id FROM ventas LIMIT 10, 101',
    'SELECT id FROM ventas LIMIT 5 OFFSET 100' => 'SELECT id FROM ventas LIMIT 5 OFFSET 100',
    'SELECT id FROM ventas LIMIT 100' => 'SELECT id FROM ventas LIMIT 100',
    'SELECT id FROM ventas LIMIT 101' => 'SELECT id FROM ventas LIMIT 101',
];
foreach ($limites as $sql => $esperado) {
    if ($validador->limitar($sql, $contexto, 100) !== $esperado) {
        throw new RuntimeException('El límite de ejecución no conserva la semántica de la consulta: ' . $sql);
    }
}
echo 'VAL-01 | Aprobado | ' . count($validas) . ' consultas autorizadas, ' . count($rechazadas) . ' consultas rechazadas y ' . count($limites) . " límites comprobados.\n";
