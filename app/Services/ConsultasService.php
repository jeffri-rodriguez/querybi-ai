<?php

namespace App\Services;

use App\Models\Consulta;
use App\Models\ResultadoConsulta;
use App\Models\Usuario;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ConsultasService
{
    public const FUENTE_EJEMPLOS = 1;
    public const ESTADOS_HISTORIAL = ['Todos', 'Pendiente', 'Completada', 'Sin resultados', 'Rechazada', 'Error', 'Ejemplo listo', 'Ejemplo sin resultados'];

    public static function id(mixed $valor): ?int
    {
        if (!is_string($valor) && !is_int($valor)) return null;
        $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
        return $id === false ? null : $id;
    }

    public function guardar(Usuario $usuario, int $fuente, string $pregunta, ?array $ejemplo = null,
        ?array $ejecucion = null, bool $preguntaPropia = false): ?int
    {
        $esEjemplo = $ejemplo !== null && !$preguntaPropia;
        $estado = $ejecucion['estado'] ?? ($esEjemplo ? ($ejemplo['filas'] ? 'Completada' : 'Sin resultados') : 'Pendiente');
        $finalizacion = $estado === 'Pendiente' ? 'NULL' : 'CURRENT_TIMESTAMP';
        // INSERT ... SELECT comprueba cuenta, empresa y fuente dentro de la misma escritura.
        $sql = "INSERT INTO historial_consultas
            (empresa_id, usuario_id, fuente_id, pregunta_usuario, tipo, ejemplo_clave, estado,
            estado_validacion, sql_generado, modelo_ia, metodo_ia, duracion_generacion_ms, mensaje_error, duracion_ms, fecha_finalizacion)
            SELECT f.empresa_id, u.id, f.id, :pregunta, :tipo, :ejemplo, :estado,
                   :validacion, :sql, :modelo_ia, :metodo_ia, :duracion_generacion_ms, :mensaje, :duracion, $finalizacion
            FROM fuentes_datos f
            JOIN empresas e ON e.id = f.empresa_id AND e.estado = 'Activo'
            JOIN usuarios u ON u.empresa_id = f.empresa_id AND u.id = :usuario
                           AND u.activo = 1 AND u.rol IN ('administrador', 'usuario')
            WHERE f.id = :fuente AND f.empresa_id = :empresa AND f.habilitada = 1";
        $afectadas = DB::affectingStatement($sql, [
            'pregunta' => $pregunta, 'tipo' => $esEjemplo ? 'ejemplo' : 'pregunta', 'ejemplo' => $ejemplo['id'] ?? null,
            'estado' => $estado, 'validacion' => $ejecucion['validacion'] ?? ($esEjemplo ? 'No aplica' : 'Pendiente'),
            'sql' => $ejecucion['sql'] ?? null, 'mensaje' => $ejecucion['mensaje'] ?? null, 'duracion' => $ejecucion['duracion'] ?? null,
            'modelo_ia' => $ejecucion['modelo_ia'] ?? null, 'metodo_ia' => $ejecucion['metodo_ia'] ?? null,
            'duracion_generacion_ms' => $ejecucion['duracion_generacion_ms'] ?? null,
            'usuario' => $usuario->id, 'fuente' => $fuente, 'empresa' => $usuario->empresa_id,
        ]);
        return $afectadas === 1 ? (int) DB::getPdo()->lastInsertId() : null;
    }

    private function alcance(Usuario $usuario, string $buscar = '', string $estado = 'Todos'): Builder
    {
        $consulta = Consulta::query()->propietario($usuario)->join('fuentes_datos as f', function ($join) {
            $join->on('f.id', '=', 'historial_consultas.fuente_id')->on('f.empresa_id', '=', 'historial_consultas.empresa_id');
        });
        if ($buscar !== '') {
            $consulta->whereRaw("pregunta_usuario LIKE ? ESCAPE '!'", ['%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $buscar) . '%']);
        }
        if ($estado !== 'Todos') {
            $consulta->where('historial_consultas.estado', match ($estado) {
                'Ejemplo listo' => 'Completada', 'Ejemplo sin resultados' => 'Sin resultados', default => $estado,
            });
            if (in_array($estado, ['Ejemplo listo', 'Ejemplo sin resultados'], true)) {
                $consulta->where('tipo', 'ejemplo')->where('estado_validacion', 'No aplica');
            } elseif (in_array($estado, ['Completada', 'Sin resultados'], true)) {
                $consulta->where(fn ($q) => $q->where('tipo', '<>', 'ejemplo')->orWhere('estado_validacion', '<>', 'No aplica'));
            }
        }
        return $consulta;
    }

    private function listado(Builder $consulta, int $limite, int $offset = 0): array
    {
        return $consulta->select('historial_consultas.id', 'pregunta_usuario', 'tipo', 'estado', 'estado_validacion',
            'fecha_consulta', 'f.nombre_conexion as fuente')
            ->orderByDesc('fecha_consulta')->orderByDesc('historial_consultas.id')->limit($limite)->offset($offset)
            ->get()->map(fn (Consulta $fila) => $fila->getAttributes())->all();
    }

    public function historial(Usuario $usuario, string $buscar, string $estado, int $pagina): array
    {
        $consulta = $this->alcance($usuario, $buscar, $estado);
        $total = (clone $consulta)->count();
        $limite = 25;
        $paginas = max(1, (int) ceil($total / $limite));
        $pagina = min($pagina, $paginas);
        return [$this->listado($consulta, $limite, ($pagina - 1) * $limite), $total, $pagina, $paginas];
    }

    public function panel(Usuario $usuario): array
    {
        $consulta = $this->alcance($usuario);
        $indicadores = (clone $consulta)->selectRaw("COUNT(*) AS total,
            COALESCE(SUM(tipo = 'pregunta' AND estado = 'Pendiente'), 0) AS pendientes,
            COALESCE(SUM(EXISTS (SELECT 1 FROM reportes r WHERE r.consulta_id = historial_consultas.id)), 0) AS reportes")
            ->first()->getAttributes();
        return [$indicadores, $this->listado($consulta, 5)];
    }

    public function buscar(Usuario $usuario, int $id): ?array
    {
        return $this->alcance($usuario)->where('historial_consultas.id', $id)
            ->select('historial_consultas.*', 'f.nombre_conexion as fuente')->first()?->getAttributes();
    }

    public function actualizarValidacion(Usuario $usuario, int $id, string $sql, array $validacion): bool
    {
        return DB::transaction(function () use ($usuario, $id, $sql, $validacion) {
            $consulta = Consulta::query()->propietario($usuario)->whereKey($id)->whereNotNull('metodo_ia')
                ->where('estado', 'Pendiente')->where('estado_validacion', 'Pendiente')->lockForUpdate()->first();
            if (!$consulta || $consulta->sql_generado !== $sql) {
                return false;
            }
            $consulta->update([
                'estado' => $validacion['estado'], 'estado_validacion' => $validacion['validacion'],
                'mensaje_error' => $validacion['mensaje'],
                'fecha_finalizacion' => $validacion['estado'] === 'Pendiente' ? null : DB::raw('CURRENT_TIMESTAMP'),
            ]);
            return true;
        });
    }

    public function guardarResultado(int $id, array $columnas, array $filas, bool $truncado = false): void
    {
        ResultadoConsulta::create(['consulta_id' => $id, 'columnas' => $columnas, 'filas' => $filas,
            'filas_guardadas' => count($filas), 'truncado' => $truncado]);
    }

    public function resultado(Usuario $usuario, int $id): ?array
    {
        return Consulta::query()->propietario($usuario)->with('resultado')->find($id)?->resultado?->toArray();
    }

    public function ejemplos(): array
    {
        return json_decode(file_get_contents(resource_path('data/ejemplos.json')), true, 32, JSON_THROW_ON_ERROR);
    }

    public static function etiquetaEstado(array $fila): string
    {
        if ($fila['tipo'] === 'ejemplo' && $fila['estado_validacion'] === 'No aplica') {
            return match ($fila['estado']) {
                'Completada' => 'Ejemplo listo', 'Sin resultados' => 'Ejemplo sin resultados', default => $fila['estado'],
            };
        }
        return $fila['estado'];
    }

    public static function fecha(string $fecha): string
    {
        return (new DateTimeImmutable($fecha))->format('d/m/Y H:i');
    }
}
