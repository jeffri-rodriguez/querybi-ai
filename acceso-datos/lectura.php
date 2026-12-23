<?php
declare(strict_types=1);

if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/base-datos.php';

const QBI_MAX_FILAS_LECTURA = 100;
const QBI_REFERENCIA_LECTURA = 'tienda_demo';

function qbi_lectura_planes(): array
{
    $mensual = <<<'SQL'
        SELECT DATE_FORMAT(fecha_venta, '%%Y-%%m') AS mes, SUM(total_importe) AS ventas
        FROM ventas
        WHERE fecha_venta >= %s AND fecha_venta < %s
        GROUP BY mes
        ORDER BY mes
        SQL;
    $columnasMensual = ['ventas' => ['fecha_venta', 'total_importe']];
    $planes = [
        'mensual' => [
            'sql' => sprintf($mensual, "'2025-01-01'", "'2025-04-01'"),
            'columnas' => $columnasMensual, 'relaciones' => [], 'limite' => QBI_MAX_FILAS_LECTURA + 1
        ],
        'productos' => [
            'sql' => <<<'SQL'
                SELECT p.nombre_producto, SUM(d.cantidad) AS unidades
                FROM productos p
                JOIN detalle_ventas d ON d.producto_id = p.id
                JOIN ventas v ON v.id = d.venta_id
                WHERE v.fecha_venta >= '2025-01-01' AND v.fecha_venta < '2025-04-01'
                GROUP BY p.id, p.nombre_producto
                ORDER BY unidades DESC, p.nombre_producto, p.id
                SQL,
            'columnas' => [
                'productos' => ['id', 'nombre_producto'], 'detalle_ventas' => ['producto_id', 'venta_id', 'cantidad'],
                'ventas' => ['id', 'fecha_venta']
            ],
            'relaciones' => ['productos.id>detalle_ventas.producto_id', 'ventas.id>detalle_ventas.venta_id'],
            'limite' => 5
        ],
        'ciudades' => [
            'sql' => <<<'SQL'
                SELECT c.ciudad, SUM(v.total_importe) AS ventas
                FROM clientes c
                JOIN ventas v ON v.cliente_id = c.id
                WHERE v.fecha_venta >= '2025-01-01' AND v.fecha_venta < '2025-04-01'
                GROUP BY c.ciudad
                ORDER BY ventas DESC, c.ciudad
                SQL,
            'columnas' => ['clientes' => ['id', 'ciudad'], 'ventas' => ['cliente_id', 'fecha_venta', 'total_importe']],
            'relaciones' => ['clientes.id>ventas.cliente_id'],
            'limite' => QBI_MAX_FILAS_LECTURA + 1
        ],
        'vacio' => [
            'sql' => sprintf($mensual, "'2024-01-01'", "'2025-01-01'"),
            'columnas' => $columnasMensual, 'relaciones' => [], 'limite' => QBI_MAX_FILAS_LECTURA + 1
        ]
    ];
    foreach ($planes as $clave => $plan) {
        $planes[$clave]['sql'] .= "\nLIMIT " . $plan['limite'];
    }
    return $planes;
}

function qbi_lectura_configuracion(?array $fuente): ?array
{
    if (!$fuente || !$fuente['habilitada'] || $fuente['referencia_credencial'] !== QBI_REFERENCIA_LECTURA) {
        return null;
    }
    $ruta = __DIR__ . '/lectura.local.php';
    if (!is_file($ruta)) {
        $ruta = dirname(__DIR__) . '/servidor/lectura.local.php';
    }
    if (!is_file($ruta)) {
        return null;
    }
    $config = require $ruta;
    if (!is_array($config) || !is_string($config['clave'] ?? null) || $config['clave'] === ''
        || !is_int($config['puerto'] ?? null) || $config['puerto'] < 1 || $config['puerto'] > 65535) {
        return null;
    }
    foreach (['host' => 'servidor', 'base' => 'base'] as $dato => $campo) {
        if (!is_string($config[$dato] ?? null) || $config[$dato] === '' || $config[$dato] !== $fuente[$campo]) {
            return null;
        }
    }
    $usuario = $config['usuario'] ?? null;
    if (!is_string($usuario) || $usuario === ''
        || !in_array($fuente['usuario'], [$usuario, $config['usuario_registrado'] ?? $usuario], true)
        || $config['puerto'] !== (int) $fuente['puerto']
        || !preg_match('/\A[a-zA-Z0-9_.:\[\]-]{1,255}\z/', $config['host'])
        || !preg_match('/\A[a-zA-Z0-9_]{1,64}\z/', $config['base'])) {
        return null;
    }
    return $config;
}

function qbi_lectura_filas(array $config, string $sql): array
{
    $dsn = 'mysql:host=' . $config['host'] . ';port=' . $config['puerto']
        . ';dbname=' . $config['base'] . ';charset=utf8mb4';
    $lector = new PDO($dsn, $config['usuario'], $config['clave'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 3,
        PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
        PDO::MYSQL_ATTR_LOCAL_INFILE => false
    ]);
    $version = (string) $lector->getAttribute(PDO::ATTR_SERVER_VERSION);
    $lector->exec(stripos($version, 'MariaDB') !== false
        ? 'SET SESSION max_statement_time = 2'
        : 'SET SESSION max_execution_time = 2000');
    $lector->exec('SET TRANSACTION READ ONLY');
    $lector->beginTransaction();
    try {
        $filas = $lector->query($sql)->fetchAll(PDO::FETCH_NUM);
        $lector->commit();
        return $filas;
    } catch (Throwable $error) {
        if ($lector->inTransaction()) {
            $lector->rollBack();
        }
        throw $error;
    }
}
