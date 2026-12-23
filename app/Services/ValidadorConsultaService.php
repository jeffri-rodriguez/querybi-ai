<?php

namespace App\Services;

use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PDOException;

class ValidadorConsultaService
{
    public function __construct(private FuentesService $fuentes, private EsquemaService $esquemas,
        private ValidadorSqlService $sql, private ConexionFuenteService $conexion) {}

    public function validar(Usuario $usuario, int $fuenteId, string $sql): array
    {
        return DB::transaction(function () use ($usuario, $fuenteId, $sql) {
            try {
                $this->sql->validar($sql, $this->contextoAutorizado($usuario, $fuenteId));
            } catch (DomainException $error) {
                return $this->rechazada($error->getMessage());
            }

            try {
                $this->conexion->prepararLectura($usuario, $fuenteId, $sql);
            } catch (DomainException) {
                return $this->pendiente('El SQL respeta el catálogo autorizado. Configura la conexión de lectura para comprobarlo en la base de datos.');
            } catch (PDOException $error) {
                return $this->falloFuente($error, $fuenteId, false);
            }

            return ['estado' => 'Pendiente', 'validacion' => 'Valida', 'mensaje' => null];
        });
    }

    /** Debe invocarse dentro de la transacción que guarda la ejecución, para conservar el bloqueo de la fuente. */
    public function sqlParaEjecucion(Usuario $usuario, int $fuenteId, string $sql): string
    {
        return $this->sql->limitar($sql, $this->contextoAutorizado($usuario, $fuenteId), ConexionFuenteService::MAX_FILAS);
    }

    private function contextoAutorizado(Usuario $usuario, int $fuenteId): array
    {
        // El mismo bloqueo de fuente se utiliza al modificar el catálogo y sus permisos.
        $fuente = $this->fuentes->buscar($usuario, $fuenteId, true);
        if ($fuente === null || !$fuente['habilitada']) {
            throw new DomainException('La fuente de datos ya no está autorizada o se encuentra deshabilitada.');
        }
        $contexto = $this->esquemas->contextoConsulta($usuario, $fuenteId);
        if ($contexto === null || !$contexto['tablas']) {
            throw new DomainException('La fuente no dispone de tablas y campos autorizados.');
        }
        return $contexto;
    }

    public function falloFuente(PDOException $error, int $fuenteId, bool $ejecucion): array
    {
        $sqlstate = (string) ($error->errorInfo[0] ?? $error->getCode());
        $codigo = (int) ($error->errorInfo[1] ?? $error->getCode());
        Log::warning('La fuente devolvió un error SQL.', ['fuente_id' => $fuenteId, 'sqlstate' => $sqlstate,
            'codigo' => $codigo, 'etapa' => $ejecucion ? 'ejecucion' : 'validacion']);
        if (in_array($codigo, [1142, 1143, 1227], true)) {
            return $this->rechazada('El usuario lector de la fuente no tiene permiso de lectura sobre todos los objetos solicitados.');
        }
        if (in_array($codigo, [1054, 1109, 1146], true)) {
            return $this->rechazada('La consulta hace referencia a una tabla o campo que no existe en la base de datos.');
        }
        if (str_starts_with($sqlstate, '42') && !in_array($codigo, [1044, 1045], true)) {
            return $this->rechazada('La base de datos rechazó el SQL. Revisa la sintaxis, los objetos existentes y los permisos de lectura.');
        }
        if ($ejecucion && !str_starts_with($sqlstate, '08') && !in_array($codigo, [1044, 1045, 2002, 2003, 2006, 2013, 2055], true)) {
            $mensaje = in_array($codigo, [1969, 3024], true)
                ? 'La consulta superó el tiempo máximo de ejecución. Reduce el período o los datos solicitados.'
                : 'No se pudo completar la lectura de datos. Revisa la consulta e intenta nuevamente.';
            return ['estado' => 'Error', 'validacion' => 'Valida', 'mensaje' => $mensaje];
        }
        return $this->pendiente('No se pudo comprobar el SQL en la fuente de datos. Revisa su conexión e intenta validar de nuevo.');
    }

    private function rechazada(string $mensaje): array
    {
        return ['estado' => 'Rechazada', 'validacion' => 'Rechazada', 'mensaje' => $mensaje];
    }

    private function pendiente(string $mensaje): array
    {
        return ['estado' => 'Pendiente', 'validacion' => 'Pendiente', 'mensaje' => $mensaje];
    }
}
