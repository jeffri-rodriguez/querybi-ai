<?php

namespace App\Services;

use App\Models\Consulta;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\DB;
use JsonException;
use LengthException;
use PDOException;

class EjecucionConsultaService
{
    public function __construct(private ConsultasService $consultas, private ValidadorConsultaService $validador,
        private ConexionFuenteService $conexion) {}

    public function ejecutar(Usuario $usuario, int $id): void
    {
        DB::transaction(function () use ($usuario, $id) {
            $consulta = Consulta::query()->propietario($usuario)->lockForUpdate()->find($id);
            if (!$consulta) {
                throw new DomainException('La consulta solicitada no está disponible en tu historial.', 404);
            }
            if ($consulta->tipo !== 'pregunta' || $consulta->metodo_ia === null || $consulta->sql_generado === null) {
                throw new DomainException('La consulta no corresponde a una generación de SQL con IA.', 409);
            }
            if (in_array($consulta->estado, ['Completada', 'Sin resultados'], true)) {
                return;
            }
            if ($consulta->estado !== 'Pendiente' || $consulta->estado_validacion !== 'Valida') {
                throw new DomainException('Solo se puede ejecutar una consulta de IA validada y pendiente.', 409);
            }

            // Se vuelve a comprobar el catálogo actual. El bloqueo de fuente se conserva hasta guardar los resultados.
            try {
                $sql = $this->validador->sqlParaEjecucion($usuario, (int) $consulta->fuente_id, $consulta->sql_generado);
            } catch (DomainException $error) {
                $this->actualizar($consulta, ['estado' => 'Rechazada', 'validacion' => 'Rechazada', 'mensaje' => $error->getMessage()]);
                return;
            }

            // Las lecturas consistentes de la plataforma comienzan después de adquirir el bloqueo de la fuente.
            $cuenta = Usuario::query()->find($usuario->id);
            if (!$cuenta || $cuenta->empresa_id !== $usuario->empresa_id || !in_array($cuenta->rol, ['administrador', 'usuario'], true)
                || !$cuenta->accesoHabilitado()) {
                throw new DomainException('Tu cuenta no está habilitada para ejecutar consultas.', 403);
            }

            $inicio = hrtime(true);
            $resultado = null;
            try {
                $resultado = $this->conexion->ejecutarConsulta($cuenta, (int) $consulta->fuente_id, $sql);
                $estado = ['estado' => $resultado['filas'] ? 'Completada' : 'Sin resultados', 'validacion' => 'Valida', 'mensaje' => null];
            } catch (DomainException) {
                $estado = ['estado' => 'Pendiente', 'validacion' => 'Pendiente',
                    'mensaje' => 'Configura una conexión de lectura válida y vuelve a validar la consulta.'];
            } catch (PDOException $error) {
                $estado = $this->validador->falloFuente($error, (int) $consulta->fuente_id, true);
            } catch (LengthException $error) {
                $estado = ['estado' => 'Error', 'validacion' => 'Valida', 'mensaje' => $error->getMessage()];
            } catch (JsonException) {
                $estado = ['estado' => 'Error', 'validacion' => 'Valida',
                    'mensaje' => 'El resultado contiene valores que no se pueden representar en la plataforma. Selecciona otros campos.'];
            }
            $duracion = (int) round((hrtime(true) - $inicio) / 1000000);

            if ($resultado !== null) {
                $maximo = ConexionFuenteService::MAX_FILAS;
                $this->consultas->guardarResultado($id, $resultado['columnas'], array_slice($resultado['filas'], 0, $maximo),
                    count($resultado['filas']) > $maximo);
            }
            $this->actualizar($consulta, $estado, $resultado !== null ? $sql : null, $duracion);
        });
    }

    private function actualizar(Consulta $consulta, array $estado, ?string $sql = null, ?int $duracion = null): void
    {
        $consulta->update([
            'estado' => $estado['estado'], 'estado_validacion' => $estado['validacion'], 'mensaje_error' => $estado['mensaje'],
            'sql_ejecutado' => $sql, 'duracion_ms' => $duracion,
            'fecha_finalizacion' => $estado['estado'] === 'Pendiente' ? null : DB::raw('CURRENT_TIMESTAMP'),
        ]);
    }
}
