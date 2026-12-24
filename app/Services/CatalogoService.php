<?php

namespace App\Services;

use App\Models\ColumnaEsquema;
use App\Models\RelacionEsquema;
use App\Models\TablaEsquema;
use App\Models\Usuario;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class CatalogoService
{
    public function __construct(private FuentesService $fuentes, private EsquemaService $esquemas) {}

    public function campos(array $esquema): array
    {
        $campos = [];
        foreach ($esquema['tablas'] as $tablaId => $tabla) {
            foreach ($tabla['columnas'] as $id => $campo) {
                $campos[$id] = $campo + ['tabla_id' => $tablaId, 'tabla' => $tabla['nombre']];
            }
        }
        return $campos;
    }

    public function registro(string $tipo, ?int $id, array $esquema, array $campos): ?array
    {
        if ($id === null) return null;
        $registros = match ($tipo) {
            'tabla' => $esquema['tablas'], 'campo' => $campos, 'relacion' => $esquema['relaciones'],
        };
        return $registros[$id] ?? throw new DomainException('El registro no está disponible en esta fuente.', 404);
    }

    public static function id(mixed $valor): ?int
    {
        if (!is_string($valor) && !is_int($valor)) return null;
        $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
        return $id === false ? null : $id;
    }

    private function guardarTabla(int $fuente, ?int $id, ?array $tabla, array $datos): void
    {
        $model = $id === null ? new TablaEsquema(['fuente_id' => $fuente])
            : TablaEsquema::query()->where('fuente_id', $fuente)->findOrFail($id);
        $model->fill(['nombre_tabla' => $datos['nombre'], 'descripcion_tabla' => $datos['descripcion'],
            'habilitada' => $tabla !== null && $tabla['habilitada'] && $tabla['nombre'] === $datos['nombre']]);
        $model->save();
    }

    private function guardarCampo(int $fuente, ?int $id, ?array $campo, array $datos, array $tablas): void
    {
        $tabla = $campo['tabla_id'] ?? self::id($datos['tabla_id']);
        $largo = mb_strlen($datos['tipo']);
        if ($tabla === null || !isset($tablas[$tabla])) {
            throw new DomainException('Selecciona una tabla de esta fuente.', 422);
        }
        if ($largo < 1 || $largo > 100 || preg_match('/[\x00-\x1F\x7F]/', $datos['tipo'])) {
            throw new DomainException('Escribe un tipo de dato válido de hasta 100 caracteres.', 422);
        }
        if ($datos['permite_nulos'] && $datos['es_clave_primaria']) {
            throw new DomainException('Un campo de clave primaria debe tener un valor.', 422);
        }
        $model = $id === null ? new ColumnaEsquema(['fuente_id' => $fuente, 'tabla_id' => $tabla])
            : ColumnaEsquema::query()->where('fuente_id', $fuente)->where('tabla_id', $tabla)->findOrFail($id);
        $model->fill(['nombre_columna' => $datos['nombre'], 'tipo_dato' => $datos['tipo'],
            'permite_nulos' => $datos['permite_nulos'], 'es_clave_primaria' => $datos['es_clave_primaria'],
            'descripcion' => $datos['descripcion'],
            'habilitada' => $campo !== null && $campo['habilitada'] && $campo['nombre'] === $datos['nombre'] && $campo['tipo'] === $datos['tipo']]);
        $model->save();
    }

    private function pares(array $datos, array $campos): array
    {
        $referencias = $datos['referencias'];
        $foraneas = $datos['foraneas'];
        if (!$referencias || !array_is_list($referencias) || !array_is_list($foraneas) || count($referencias) !== count($foraneas)) {
            throw new DomainException('Indica al menos un par completo de campos para la relación.', 422);
        }
        $pares = $vistasReferencia = $vistasForanea = [];
        $tablaReferencia = $tablaForanea = null;
        foreach ($referencias as $posicion => $valor) {
            $referencia = self::id($valor);
            $foranea = self::id($foraneas[$posicion]);
            if ($referencia === $foranea || !isset($campos[$referencia], $campos[$foranea])) {
                throw new DomainException('Cada par debe usar dos campos distintos de esta fuente.', 422);
            }
            $tablaReferencia ??= $campos[$referencia]['tabla_id'];
            $tablaForanea ??= $campos[$foranea]['tabla_id'];
            if ($campos[$referencia]['tabla_id'] !== $tablaReferencia || $campos[$foranea]['tabla_id'] !== $tablaForanea) {
                throw new DomainException('Los pares deben vincular las mismas tablas en el mismo sentido.', 422);
            }
            if (isset($vistasReferencia[$referencia]) || isset($vistasForanea[$foranea])) {
                throw new DomainException('Cada campo puede aparecer una vez por lado de la relación.', 422);
            }
            $vistasReferencia[$referencia] = $vistasForanea[$foranea] = true;
            $pares[] = ['referencia' => $referencia, 'foranea' => $foranea];
        }
        return $pares;
    }

    private function guardarRelacion(int $fuente, ?array $relacion, array $datos, array $campos): void
    {
        if (!in_array($datos['cardinalidad'], ['1:1', '1:N'], true)) {
            throw new DomainException('Selecciona una cardinalidad válida.', 422);
        }
        $pares = $this->pares($datos, $campos);
        if ($relacion !== null) {
            RelacionEsquema::query()->where('fuente_id', $fuente)->where('nombre_restriccion', $relacion['nombre'])->delete();
        }
        foreach ($pares as $indice => $par) {
            RelacionEsquema::create(['fuente_id' => $fuente, 'nombre_restriccion' => $datos['nombre'],
                'posicion' => $indice + 1, 'columna_referenciada_id' => $par['referencia'], 'columna_foranea_id' => $par['foranea'],
                'cardinalidad' => $datos['cardinalidad'], 'habilitada' => false]);
        }
        $camposForaneos = array_unique(array_merge(array_column($pares, 'foranea'), array_column($relacion['partes'] ?? [], 'foranea_id')));
        foreach ($camposForaneos as $campo) {
            ColumnaEsquema::query()->where('fuente_id', $fuente)->whereKey($campo)->update([
                'es_clave_foranea' => RelacionEsquema::query()->where('fuente_id', $fuente)->where('columna_foranea_id', $campo)->exists(),
            ]);
        }
    }

    public function guardar(Usuario $usuario, int $fuenteId, string $tipo, ?int $id, string $revision, array $datos): void
    {
        $largo = mb_strlen($datos['nombre']);
        if ($largo < 1 || $largo > 64 || preg_match('/[\x00-\x1F\x7F]/', $datos['nombre'])) {
            throw new DomainException('Escribe un nombre válido de hasta 64 caracteres.', 422);
        }
        if (mb_strlen($datos['descripcion']) > 400) {
            throw new DomainException('La descripción admite hasta 400 caracteres.', 422);
        }
        try {
            DB::transaction(function () use ($usuario, $fuenteId, $tipo, $id, $revision, $datos) {
                $fuente = $this->fuentes->buscar($usuario, $fuenteId, true);
                if ($fuente === null) {
                    throw new DomainException('No hay una fuente accesible con ese identificador.', 404);
                }
                if (!$fuente['habilitada']) {
                    throw new DomainException('Habilita la fuente para modificar su catálogo.', 409);
                }
                $esquema = $this->esquemas->leer($usuario, $fuenteId);
                if (!hash_equals($this->esquemas->revision($fuente, $esquema), $revision)) {
                    throw new DomainException('Otro cambio modificó este esquema. Vuelve a abrir el registro.', 409);
                }
                $campos = $this->campos($esquema);
                $registro = $this->registro($tipo, $id, $esquema, $campos);
                match ($tipo) {
                    'tabla' => $this->guardarTabla($fuenteId, $id, $registro, $datos),
                    'campo' => $this->guardarCampo($fuenteId, $id, $registro, $datos, $esquema['tablas']),
                    'relacion' => $this->guardarRelacion($fuenteId, $registro, $datos, $campos),
                };
            });
        } catch (QueryException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
                throw new DomainException('Ya existe un registro con ese nombre en el mismo catálogo.', 422);
            }
            throw $error;
        }
    }
}
