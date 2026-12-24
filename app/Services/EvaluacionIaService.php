<?php

namespace App\Services;

use App\Models\EvaluacionIa;
use App\Models\Usuario;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use PDOException;

class EvaluacionIaService
{
    public function __construct(private FuentesService $fuentes, private ConexionFuenteService $conexion,
        private ValidadorConsultaService $validador, private GeneracionConsultaService $generacion,
        private ConsultasService $consultas) {}

    public function casos(): array
    {
        return json_decode(file_get_contents(resource_path('data/evaluacion-ia.json')), true, 32, JSON_THROW_ON_ERROR);
    }

    public function versionCasos(): string
    {
        return hash('sha256', json_encode($this->casos(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    public function disponible(Usuario $usuario, bool $bloquear = false): bool
    {
        if ($usuario->rol !== 'administrador' || !$usuario->accesoHabilitado()) {
            return false;
        }
        $fuente = $this->fuentes->buscar($usuario, ConsultasService::FUENTE_EJEMPLOS, $bloquear);
        return $fuente !== null && $fuente['habilitada'] && $fuente['base'] === 'rkhklybi_QueryBI_TiendaDemo'
            && $fuente['referencia_credencial'] === 'tienda_demo' && !$fuente['credencial_guardada']
            && $this->conexion->disponible($usuario, ConsultasService::FUENTE_EJEMPLOS);
    }

    public function ejecutar(Usuario $usuario, string $casoClave, string $metodo): int
    {
        $caso = $this->casos()[$casoClave] ?? null;
        if ($caso === null || !isset(GeminiSqlService::METODOS[$metodo])) {
            throw new DomainException('Selecciona un caso y una estrategia válidos.', 422);
        }
        if (!$this->generacion->disponible()) {
            throw new DomainException('Configura Gemini antes de iniciar una evaluación.', 422);
        }

        // Se conserva la fuente sintética durante toda la prueba y se guarda la traza junto con la consulta.
        return DB::transaction(function () use ($usuario, $casoClave, $caso, $metodo) {
            if (!$this->disponible($usuario, true)) {
                throw new DomainException('La evaluación requiere la fuente sintética Tienda Demo habilitada con su lector de demostración.', 409);
            }
            $fuenteId = ConsultasService::FUENTE_EJEMPLOS;
            try {
                $sqlReferencia = $this->validador->sqlParaEjecucion($usuario, $fuenteId, $caso['sql']);
                $esperado = $this->conexion->ejecutarConsulta($usuario, $fuenteId, $sqlReferencia);
            } catch (DomainException | PDOException) {
                throw new DomainException('No se pudo obtener la referencia del caso. Revisa la conexión y el esquema autorizado de Tienda Demo.', 409);
            }
            if (count($esperado['filas']) > ConexionFuenteService::MAX_FILAS) {
                throw new DomainException('La referencia excede el límite de filas de evaluación.', 409);
            }

            $generada = $this->generacion->registrarConTraza($usuario, $fuenteId, $caso['pregunta'], $metodo);
            $id = $generada['id'];
            $fila = $id === null ? null : $this->consultas->buscar($usuario, $id);
            if (!$fila || $generada['solicitud'] === null) {
                throw new DomainException('La fuente dejó de estar disponible para la evaluación.', 409);
            }
            $obtenido = $this->consultas->resultado($usuario, $id);

            $validez = match ($fila['estado_validacion']) {
                'Valida' => true,
                'Rechazada' => false,
                default => $fila['estado'] === 'Rechazada' ? false : null,
            };
            $exactitud = match (true) {
                $obtenido !== null => !$obtenido['truncado'] && $this->coinciden($esperado, $obtenido, $caso['orden_importa']),
                $validez === false || ($validez === true && $fila['estado'] === 'Error') => false,
                default => null,
            };

            $evaluacion = EvaluacionIa::create([
                'consulta_id' => $id, 'caso_clave' => $casoClave, 'version_casos' => $this->versionCasos(),
                'metodo' => $metodo, 'modelo' => $fila['modelo_ia'], 'version_prompt' => $generada['solicitud']['version_prompt'],
                'sql_valido' => $validez, 'exactitud' => $exactitud, 'generacion_ms' => $fila['duracion_generacion_ms'],
                'ejecucion_ms' => $fila['duracion_ms'],
                'traza' => [
                    'fuente' => 'Tienda Demo (datos sintéticos)', 'caso' => $caso, 'solicitud' => $generada['solicitud'],
                    'referencia' => ['sql_ejecutado' => $sqlReferencia, 'resultado' => $esperado],
                    'respuesta' => ['sql_generado' => $fila['sql_generado'], 'sql_ejecutado' => $fila['sql_ejecutado'],
                        'estado' => $fila['estado'], 'validacion' => $fila['estado_validacion'], 'mensaje' => $fila['mensaje_error'],
                        'resultado' => $obtenido === null ? null : array_intersect_key($obtenido, array_flip(['columnas', 'filas', 'truncado']))],
                ],
            ]);
            return (int) $evaluacion->id;
        });
    }

    /** Compara valores por posición de columna, con multiplicidad y orden cuando lo exige el caso. */
    private function coinciden(array $esperado, array $obtenido, bool $ordenImporta): bool
    {
        if (count($esperado['columnas']) !== count($obtenido['columnas'])) {
            return false;
        }
        $normalizar = fn (array $filas) => array_map(fn (array $fila) =>
            json_encode(array_map($this->normalizarValor(...), $fila), JSON_THROW_ON_ERROR), $filas);
        $referencia = $normalizar($esperado['filas']);
        $respuesta = $normalizar($obtenido['filas']);
        if (!$ordenImporta) {
            sort($referencia, SORT_STRING);
            sort($respuesta, SORT_STRING);
        }
        return $referencia === $respuesta;
    }

    private function normalizarValor(mixed $valor): mixed
    {
        if ($valor !== null && preg_match('/\A([+-]?)(\d+)(?:\.(\d+))?\z/', (string) $valor, $partes)) {
            $entero = ltrim($partes[2], '0') ?: '0';
            $decimal = rtrim($partes[3] ?? '', '0');
            $signo = $partes[1] === '-' && ($entero !== '0' || $decimal !== '') ? '-' : '';
            return $signo . $entero . ($decimal !== '' ? '.' . $decimal : '');
        }
        return $valor;
    }

    private function alcance(Usuario $usuario): Builder
    {
        if ($usuario->rol !== 'administrador' || !$usuario->accesoHabilitado()) {
            throw new DomainException('El acceso a las evaluaciones está restringido a administradores.', 403);
        }
        return EvaluacionIa::query()->join('historial_consultas as h', 'h.id', '=', 'evaluaciones_ia.consulta_id')
            ->where('h.empresa_id', $usuario->empresa_id)->where('h.fuente_id', ConsultasService::FUENTE_EJEMPLOS);
    }

    public function listado(Usuario $usuario, string $caso)
    {
        return $this->alcance($usuario)->when($caso !== '', fn ($q) => $q->where('caso_clave', $caso))
            ->select('evaluaciones_ia.id', 'consulta_id', 'caso_clave', 'metodo', 'modelo', 'sql_valido', 'exactitud',
                'generacion_ms', 'ejecucion_ms', 'evaluaciones_ia.creacion')
            ->orderByDesc('evaluaciones_ia.id')->paginate(20)->appends(['caso' => $caso]);
    }

    public function resumen(Usuario $usuario, string $caso): array
    {
        return $this->alcance($usuario)->when($caso !== '', fn ($q) => $q->where('caso_clave', $caso))
            ->selectRaw('metodo, modelo, version_casos, version_prompt, COUNT(*) AS intentos,
                COUNT(sql_valido) AS evaluables_sql, SUM(sql_valido) AS validos,
                COUNT(exactitud) AS evaluables_exactitud, SUM(exactitud) AS aciertos,
                COUNT(DISTINCT caso_clave) AS casos, AVG(generacion_ms) AS promedio_generacion, AVG(ejecucion_ms) AS promedio_ejecucion')
            ->groupBy('metodo', 'modelo', 'version_casos', 'version_prompt')->orderBy('modelo')->orderBy('metodo')
            ->get()->map(fn (EvaluacionIa $fila) => $fila->getAttributes())->all();
    }

    public function buscar(Usuario $usuario, int $id): ?EvaluacionIa
    {
        return $this->alcance($usuario)->select('evaluaciones_ia.*')->where('evaluaciones_ia.id', $id)->first();
    }
}
