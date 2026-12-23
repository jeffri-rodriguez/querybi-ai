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
            // Bloquea la fuente mientras se comprueba el catálogo y se prepara la consulta.
            $fuente = $this->fuentes->buscar($usuario, $fuenteId, true);
            if ($fuente === null || !$fuente['habilitada']) {
                return $this->rechazada('La fuente de datos ya no está autorizada o se encuentra deshabilitada.');
            }
            $contexto = $this->esquemas->contextoConsulta($usuario, $fuenteId);
            if ($contexto === null || !$contexto['tablas']) {
                return $this->rechazada('La fuente no dispone de tablas y campos autorizados.');
            }

            try {
                $this->sql->validar($sql, $contexto);
            } catch (DomainException $error) {
                return $this->rechazada($error->getMessage());
            }

            try {
                $this->conexion->prepararLectura($usuario, $fuenteId, $sql);
            } catch (DomainException) {
                return $this->pendiente('El SQL respeta el catálogo autorizado. Configura la conexión de lectura para comprobarlo en la base de datos.');
            } catch (PDOException $error) {
                $sqlstate = (string) ($error->errorInfo[0] ?? $error->getCode());
                $codigo = (int) ($error->errorInfo[1] ?? 0);
                Log::warning('No se pudo preparar una consulta SQL.', ['fuente_id' => $fuenteId, 'sqlstate' => $sqlstate, 'codigo' => $codigo]);
                if (in_array($codigo, [1142, 1143, 1227], true)) {
                    return $this->rechazada('El usuario lector de la fuente no tiene permiso de lectura sobre todos los objetos solicitados.');
                }
                if (in_array($codigo, [1054, 1109, 1146], true)) {
                    return $this->rechazada('La consulta hace referencia a una tabla o campo que no existe en la base de datos.');
                }
                if (str_starts_with($sqlstate, '42') && !in_array($codigo, [1044, 1045], true)) {
                    return $this->rechazada('La base de datos rechazó el SQL. Revisa la sintaxis, los objetos existentes y los permisos de lectura.');
                }
                return $this->pendiente('No se pudo comprobar el SQL en la fuente de datos. Revisa su conexión e intenta validar de nuevo.');
            }

            return ['estado' => 'Pendiente', 'validacion' => 'Valida', 'mensaje' => null];
        });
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
