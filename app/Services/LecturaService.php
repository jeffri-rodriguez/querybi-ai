<?php

namespace App\Services;

use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PDO;
use PDOException;
use Throwable;

class LecturaService
{
    public const MAX_FILAS = 100;
    private const REFERENCIA = 'tienda_demo';

    public function __construct(private FuentesService $fuentes, private EsquemaService $esquemas, private ConsultasService $consultas) {}

    private function planes(): array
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
                'columnas' => $columnasMensual, 'relaciones' => [], 'limite' => self::MAX_FILAS + 1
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
                'limite' => self::MAX_FILAS + 1
            ],
            'vacio' => [
                'sql' => sprintf($mensual, "'2024-01-01'", "'2025-01-01'"),
                'columnas' => $columnasMensual, 'relaciones' => [], 'limite' => self::MAX_FILAS + 1
            ]
        ];
        foreach ($planes as $clave => $plan) {
            $planes[$clave]['sql'] .= "\nLIMIT " . $plan['limite'];
        }
        return $planes;
    }

    private function configuracion(?array $fuente): ?array
    {
        if (!$fuente || !$fuente['habilitada'] || $fuente['referencia_credencial'] !== self::REFERENCIA) {
            return null;
        }
        $config = config('querybi.lectura');
        if (!is_string($config['clave'] ?? null) || $config['clave'] === ''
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

    private function filas(array $config, string $sql): array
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

    public function preguntasDisponibles(): array
    {
        return array_intersect_key($this->consultas->ejemplos(), $this->planes());
    }

    public function disponible(?array $fuente): bool
    {
        return $this->configuracion($fuente) !== null;
    }

    private function normalizarPregunta(string $texto): string
    {
        $texto = strtr($texto, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u',
            'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ü' => 'u', 'Ñ' => 'ñ'
        ]);
        $texto = preg_replace('/[\p{Z}\s]+/u', ' ', $texto) ?? $texto;
        $texto = preg_replace('/\A[¿¡?! ]+|[?!\. ]+\z/u', '', $texto) ?? $texto;
        return strtolower($texto);
    }

    public function reconocer(string $pregunta, array $ejemplos): ?array
    {
        $buscada = $this->normalizarPregunta($pregunta);
        foreach ($ejemplos as $ejemplo) {
            foreach ([$ejemplo['pregunta'], ...($ejemplo['variantes'] ?? [])] as $opcion) {
                if ($buscada === $this->normalizarPregunta($opcion)) {
                    return $ejemplo;
                }
            }
        }
        return null;
    }

    private function validar(Usuario $usuario, array $plan, int $fuenteId): bool
    {
        $esquema = $this->esquemas->leer($usuario, $fuenteId);
        $permitido = $this->esquemas->autorizado($esquema, true);
        $columnas = [];
        foreach ($esquema['tablas'] as $tabla) {
            foreach ($tabla['columnas'] as $id => $columna) {
                if (isset($permitido['columnas'][$id])) {
                    $columnas[$tabla['nombre']][$columna['nombre']] = true;
                }
            }
        }
        foreach ($plan['columnas'] as $tabla => $requeridas) {
            foreach ($requeridas as $columna) {
                if (!isset($columnas[$tabla][$columna])) {
                    return false;
                }
            }
        }
        $relaciones = [];
        foreach ($esquema['relaciones'] as $id => $relacion) {
            if (isset($permitido['relaciones'][$id]) && count($relacion['partes']) === 1) {
                $parte = reset($relacion['partes']);
                $relaciones[$parte['referencia'] . '>' . $parte['foranea']] = true;
            }
        }
        foreach ($plan['relaciones'] as $relacion) {
            if (!isset($relaciones[$relacion])) {
                return false;
            }
        }
        return true;
    }

    public function ejecutar(Usuario $usuario, array $ejemplo, ?string $pregunta = null): ?int
    {
        $plan = $this->planes()[$ejemplo['id']] ?? null;
        if (!$plan) {
            throw new DomainException('Selecciona una consulta de lectura disponible.');
        }
        return DB::transaction(function () use ($usuario, $plan, $ejemplo, $pregunta): ?int {
            $fuente = $this->fuentes->buscar($usuario, ConsultasService::FUENTE_EJEMPLOS, true);
            $config = $this->configuracion($fuente);
            $preguntaPropia = $pregunta !== null;
            if ($config === null && !$preguntaPropia) {
                throw new DomainException('La conexión de lectura de Tienda Demo no está habilitada.');
            }
            $inicio = hrtime(true);
            $filas = null;
            $sql = $plan['sql'];
            if ($config === null) {
                $ejecucion = ['mensaje' => 'Habilita la conexión de lectura de Tienda Demo antes de volver a enviar esta pregunta.'];
            } elseif (!$this->validar($usuario, $plan, ConsultasService::FUENTE_EJEMPLOS)) {
                $ejecucion = [
                    'estado' => 'Rechazada', 'validacion' => 'Rechazada',
                    'mensaje' => 'El esquema no autoriza todos los campos o relaciones requeridos por esta consulta.'
                ];
            } else {
                $ejecucion = ['sql' => $sql, 'validacion' => 'Valida'];
                try {
                    $filas = $this->filas($config, $sql);
                    $ejecucion['estado'] = $filas ? 'Completada' : 'Sin resultados';
                } catch (PDOException $error) {
                    Log::warning('No se pudo ejecutar la lectura de datos.', ['codigo' => $error->getCode()]);
                    $ejecucion['estado'] = 'Error';
                    $ejecucion['mensaje'] = 'No se pudo completar la lectura de Tienda Demo.';
                }
            }
            if ($config !== null) {
                $ejecucion['duracion'] = (int) round((hrtime(true) - $inicio) / 1000000);
            }
            $id = $this->consultas->guardar($usuario, ConsultasService::FUENTE_EJEMPLOS, $pregunta ?? $ejemplo['pregunta'], $ejemplo, $ejecucion, $preguntaPropia);
            if ($id === null) {
                if ($preguntaPropia) {
                    return null;
                }
                throw new DomainException('La consulta ya no está disponible para tu cuenta.');
            }
            if ($filas !== null) {
                $truncado = count($filas) > self::MAX_FILAS;
                $this->consultas->guardarResultado(
                    $id, $ejemplo['columnas'], array_slice($filas, 0, self::MAX_FILAS), $truncado
                );
            }
            return $id;
        });
    }

    public function resultado(Usuario $usuario, array $registro, array $ejemplo): ?array
    {
        if (!in_array($registro['estado'], ['Completada', 'Sin resultados'], true)) {
            return null;
        }
        $resultado = $this->consultas->resultado($usuario, (int) $registro['id']);
        if (!$resultado) {
            return null;
        }
        return array_replace($ejemplo, [
            'columnas' => $resultado['columnas'],
            'filas' => $resultado['filas'],
            'sql' => $registro['sql_generado'], 'ejecutado' => true,
            'truncado' => (bool) $resultado['truncado']
        ]);
    }
}
