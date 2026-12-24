<?php

namespace App\Services;

use App\Models\FuenteDatos;
use App\Models\Usuario;
use DomainException;
use Illuminate\Contracts\Encryption\DecryptException;
use LengthException;
use PDO;
use PDOException;
use Throwable;

class ConexionFuenteService
{
    public const MAX_FILAS = 100;
    private const MAX_BYTES_RESULTADO = 2_000_000;

    public function disponible(Usuario $usuario, int $fuenteId): bool
    {
        return $this->configuracion($usuario, $fuenteId) !== null;
    }

    public function probar(Usuario $usuario, int $fuenteId): void
    {
        $this->ejecutarLectura($usuario, $fuenteId, 'SELECT 1');
    }

    /** Comprueba SQL previamente autorizado mediante una preparación nativa, sin ejecutarlo. */
    public function prepararLectura(Usuario $usuario, int $fuenteId, string $sql): void
    {
        $lector = $this->conectar($usuario, $fuenteId);
        $lector->prepare($sql);
    }

    /**
     * Ejecuta SQL de lectura previamente autorizado por la aplicación.
     */
    public function ejecutarLectura(Usuario $usuario, int $fuenteId, string $sql): array
    {
        return $this->ejecutarConsulta($usuario, $fuenteId, $sql)['filas'];
    }

    /** Lee SQL ya autorizado y limitado, conservando los nombres reales de todas las columnas. */
    public function ejecutarConsulta(Usuario $usuario, int $fuenteId, string $sql): array
    {
        $lector = $this->conectar($usuario, $fuenteId);
        $lector->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        $lector->exec('SET TRANSACTION READ ONLY');
        $lector->beginTransaction();
        $sentencia = null;
        try {
            $sentencia = $lector->prepare($sql);
            $sentencia->execute();
            $columnas = [];
            for ($indice = 0; $indice < $sentencia->columnCount(); $indice++) {
                $metadatos = $sentencia->getColumnMeta($indice);
                $columnas[] = $metadatos['name'] ?? 'Columna ' . ($indice + 1);
            }
            $bytes = strlen(json_encode($columnas, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
            $filas = [];
            while (count($filas) <= self::MAX_FILAS && ($fila = $sentencia->fetch(PDO::FETCH_NUM)) !== false) {
                $tamano = 0;
                foreach ($fila as $valor) {
                    $tamano += is_string($valor) ? strlen($valor) : 32;
                }
                if ($bytes + $tamano > self::MAX_BYTES_RESULTADO) {
                    throw new LengthException('El resultado es demasiado grande. Reduce las columnas o los datos solicitados.');
                }
                $bytes += strlen(json_encode($fila, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
                if ($bytes > self::MAX_BYTES_RESULTADO) {
                    throw new LengthException('El resultado es demasiado grande. Reduce las columnas o los datos solicitados.');
                }
                $filas[] = $fila;
            }
            $sentencia->closeCursor();
            $lector->commit();
            return ['columnas' => $columnas, 'filas' => $filas];
        } catch (Throwable $error) {
            try {
                $sentencia?->closeCursor();
                if ($lector->inTransaction()) {
                    $lector->rollBack();
                }
            } catch (PDOException) {
                // La conexión se cierra al terminar; se conserva el error original de lectura.
            }
            throw $error;
        }
    }

    private function conectar(Usuario $usuario, int $fuenteId): PDO
    {
        $config = $this->configuracion($usuario, $fuenteId);
        if ($config === null) {
            throw new DomainException('Configura una credencial de conexión válida y habilita la fuente.', 422);
        }
        return $this->abrir($config);
    }

    private function configuracion(Usuario $usuario, int $fuenteId): ?array
    {
        if ($usuario->empresa_id === null) {
            return null;
        }
        $fuente = FuenteDatos::query()->where('empresa_id', $usuario->empresa_id)->where('habilitada', true)->find($fuenteId);
        if (!$fuente || !in_array($fuente->motor, ['MySQL', 'MariaDB'], true) || !FuentesService::basePermitida($fuente->nombre_bd)) {
            return null;
        }

        try {
            $clave = $fuente->credencial_cifrada;
        } catch (DecryptException) {
            return null;
        }

        $config = $clave !== null
            ? ['host' => $fuente->host, 'puerto' => $fuente->puerto, 'base' => $fuente->nombre_bd,
                'usuario' => $fuente->usuario_db, 'clave' => $clave]
            : $this->referenciaConfigurada($fuente);

        if ($config === null
            || !is_string($config['host'] ?? null) || !preg_match('/\A[a-zA-Z0-9_.:\[\]-]{1,255}\z/', $config['host'])
            || !is_int($config['puerto'] ?? null) || $config['puerto'] < 1 || $config['puerto'] > 65535
            || !is_string($config['base'] ?? null) || !preg_match('/\A[a-zA-Z0-9_]{1,64}\z/', $config['base'])
            || !is_string($config['usuario'] ?? null) || $config['usuario'] === ''
            || !is_string($config['clave'] ?? null) || str_contains($config['clave'], "\0")) {
            return null;
        }
        return $config;
    }

    private function referenciaConfigurada(FuenteDatos $fuente): ?array
    {
        if ($fuente->referencia_credencial !== 'tienda_demo' || $fuente->id !== ConsultasService::FUENTE_EJEMPLOS) {
            return null;
        }
        $config = config('querybi.lectura');
        if (!is_array($config) || !is_string($config['clave'] ?? null) || $config['clave'] === ''
            || ($config['host'] ?? null) !== $fuente->host || ($config['base'] ?? null) !== $fuente->nombre_bd
            || ($config['puerto'] ?? null) !== $fuente->puerto
            || !in_array($fuente->usuario_db, [$config['usuario'] ?? null, $config['usuario_registrado'] ?? null], true)) {
            return null;
        }
        return $config;
    }

    private function abrir(#[\SensitiveParameter] array $config): PDO
    {
        $dsn = 'mysql:host=' . $config['host'] . ';port=' . $config['puerto'] .
            ';dbname=' . $config['base'] . ';charset=utf8mb4';
        $lector = new PDO($dsn, $config['usuario'], $config['clave'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 3,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
            PDO::MYSQL_ATTR_LOCAL_INFILE => false,
        ]);
        $version = (string) $lector->getAttribute(PDO::ATTR_SERVER_VERSION);
        $lector->exec(stripos($version, 'MariaDB') !== false
            ? 'SET SESSION max_statement_time = 2'
            : 'SET SESSION max_execution_time = 2000');
        return $lector;
    }
}
