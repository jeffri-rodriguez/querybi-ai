<?php

namespace App\Services;

use App\Models\ColumnaEsquema;
use App\Models\RelacionEsquema;
use App\Models\TablaEsquema;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\DB;
use stdClass;

class EsquemaService
{
    public function __construct(private FuentesService $fuentes) {}

    public function leer(Usuario $usuario, int $fuenteId): array
    {
        if (!$this->fuentes->buscar($usuario, $fuenteId)) {
            return ['tablas' => [], 'relaciones' => []];
        }
        $tablas = [];
        foreach (TablaEsquema::query()->where('fuente_id', $fuenteId)->with('columnas')->orderBy('nombre_tabla')->orderBy('id')->get() as $tabla) {
            $columnas = [];
            foreach ($tabla->columnas as $columna) {
                $columnas[$columna->id] = ['nombre' => $columna->nombre_columna, 'tipo' => $columna->tipo_dato,
                    'descripcion' => $columna->descripcion ?? '', 'permite_nulos' => $columna->permite_nulos,
                    'es_clave_primaria' => $columna->es_clave_primaria, 'habilitada' => $columna->habilitada];
            }
            $tablas[$tabla->id] = ['nombre' => $tabla->nombre_tabla, 'descripcion' => $tabla->descripcion_tabla ?? '',
                'habilitada' => $tabla->habilitada, 'columnas' => $columnas];
        }
        $relaciones = [];
        $grupos = [];
        $partes = RelacionEsquema::query()->where('fuente_id', $fuenteId)
            ->with(['referencia.tabla', 'foranea.tabla'])->orderBy('nombre_restriccion')->orderBy('posicion')->orderBy('id')->get();
        foreach ($partes as $parte) {
            $nombre = $parte->nombre_restriccion;
            $grupos[$nombre] ??= $parte->id;
            $id = $grupos[$nombre];
            $relaciones[$id] ??= ['nombre' => $nombre, 'cardinalidad' => $parte->cardinalidad, 'habilitada' => true, 'partes' => []];
            $relaciones[$id]['habilitada'] = $relaciones[$id]['habilitada'] && $parte->habilitada;
            $relaciones[$id]['partes'][$parte->id] = [
                'referencia_id' => $parte->referencia->id,
                'referencia' => $parte->referencia->tabla->nombre_tabla . '.' . $parte->referencia->nombre_columna,
                'foranea_id' => $parte->foranea->id,
                'foranea' => $parte->foranea->tabla->nombre_tabla . '.' . $parte->foranea->nombre_columna,
                'habilitada' => $parte->habilitada,
            ];
        }
        return ['tablas' => $tablas, 'relaciones' => $relaciones];
    }

    public function autorizado(array $esquema, bool $fuenteHabilitada): array
    {
        $permitido = ['tablas' => [], 'columnas' => [], 'relaciones' => []];
        if (!$fuenteHabilitada) {
            return $permitido;
        }
        foreach ($esquema['tablas'] as $tablaId => $tabla) {
            if ($tabla['habilitada']) {
                $permitido['tablas'][$tablaId] = true;
                foreach ($tabla['columnas'] as $columnaId => $columna) {
                    if ($columna['habilitada']) {
                        $permitido['columnas'][$columnaId] = true;
                    }
                }
            }
        }
        foreach ($esquema['relaciones'] as $relacionId => $relacion) {
            $completa = $relacion['habilitada'];
            foreach ($relacion['partes'] as $parte) {
                $completa = $completa && isset($permitido['columnas'][$parte['referencia_id']], $permitido['columnas'][$parte['foranea_id']]);
            }
            if ($completa) {
                $permitido['relaciones'][$relacionId] = true;
            }
        }
        return $permitido;
    }

    public function contextoConsulta(Usuario $usuario, int $fuenteId): ?array
    {
        $fuente = $this->fuentes->buscar($usuario, $fuenteId);
        if ($fuente === null || !$fuente['habilitada']) {
            return null;
        }

        $esquema = $this->leer($usuario, $fuenteId);
        $permitido = $this->autorizado($esquema, true);
        $tablas = $campos = [];
        foreach (array_intersect_key($esquema['tablas'], $permitido['tablas']) as $tabla) {
            $columnas = [];
            foreach (array_intersect_key($tabla['columnas'], $permitido['columnas']) as $id => $columna) {
                $campos[$id] = ['tabla' => $tabla['nombre'], 'columna' => $columna['nombre']];
                $columnas[] = [
                    'nombre' => $columna['nombre'], 'tipo' => $columna['tipo'],
                    'descripcion' => $columna['descripcion'], 'permite_nulos' => $columna['permite_nulos'],
                    'es_clave_primaria' => $columna['es_clave_primaria'],
                ];
            }
            if ($columnas) {
                $tablas[] = ['nombre' => $tabla['nombre'], 'descripcion' => $tabla['descripcion'], 'columnas' => $columnas];
            }
        }

        $relaciones = [];
        foreach (array_intersect_key($esquema['relaciones'], $permitido['relaciones']) as $relacion) {
            $pares = [];
            foreach ($relacion['partes'] as $parte) {
                $pares[] = ['referencia' => $campos[$parte['referencia_id']], 'foranea' => $campos[$parte['foranea_id']]];
            }
            $relaciones[] = ['nombre' => $relacion['nombre'], 'cardinalidad' => $relacion['cardinalidad'], 'pares' => $pares];
        }

        return ['motor' => $fuente['motor'], 'tablas' => $tablas, 'relaciones' => $relaciones];
    }

    public function revision(array $fuente, array $esquema): string
    {
        return hash('sha256', serialize([$fuente, $esquema]));
    }

    private function seleccion(array $esquema, string $json): array
    {
        $actuales = ['tablas' => [], 'columnas' => [], 'relaciones' => []];
        foreach ($esquema['tablas'] as $id => $tabla) {
            $actuales['tablas'][$id] = $tabla['habilitada'];
            foreach ($tabla['columnas'] as $columnaId => $columna) {
                $actuales['columnas'][$columnaId] = $columna['habilitada'];
            }
        }
        foreach ($esquema['relaciones'] as $id => $relacion) {
            $actuales['relaciones'][$id] = $relacion['partes'];
        }
        $entrada = json_decode($json, false, 4);
        if (!($entrada instanceof stdClass) || count(get_object_vars($entrada)) !== count($actuales)) {
            throw new DomainException('La selección está incompleta. Vuelve a marcar los permisos.', 422);
        }
        $cambios = [];
        foreach ($actuales as $grupo => $registros) {
            $ids = $entrada->{$grupo} ?? null;
            if (!is_array($ids)) {
                throw new DomainException('La selección está incompleta. Vuelve a marcar los permisos.', 422);
            }
            $seleccionados = [];
            foreach ($ids as $id) {
                if (!is_int($id) || !array_key_exists($id, $registros) || isset($seleccionados[$id])) {
                    throw new DomainException('La selección contiene un permiso inválido para esta fuente.', 422);
                }
                $seleccionados[$id] = true;
            }
            $cambios[$grupo] = [];
            foreach ($registros as $id => $actual) {
                $habilitar = isset($seleccionados[$id]);
                if ($grupo === 'relaciones') {
                    foreach ($actual as $parteId => $parte) {
                        if ($parte['habilitada'] !== $habilitar) {
                            $cambios[$grupo][$parteId] = $habilitar;
                        }
                    }
                } elseif ($actual !== $habilitar) {
                    $cambios[$grupo][$id] = $habilitar;
                }
            }
        }
        return $cambios;
    }

    public function guardar(Usuario $usuario, int $id, string $revision, string $seleccion): void
    {
        DB::transaction(function () use ($usuario, $id, $revision, $seleccion) {
            $fuente = $this->fuentes->buscar($usuario, $id, true);
            if ($fuente === null) {
                throw new DomainException('No hay una fuente accesible con ese identificador.', 404);
            }
            if (!$fuente['habilitada']) {
                throw new DomainException('La fuente está deshabilitada. Actívala para editar sus permisos.', 409);
            }
            $esquema = $this->leer($usuario, $id);
            if (!$esquema['tablas'] || !hash_equals($this->revision($fuente, $esquema), $revision)) {
                throw new DomainException('El esquema cambió desde que abriste el formulario. Revisa la selección actual.', 409);
            }
            $modelos = ['tablas' => TablaEsquema::class, 'columnas' => ColumnaEsquema::class, 'relaciones' => RelacionEsquema::class];
            foreach ($this->seleccion($esquema, $seleccion) as $grupo => $cambios) {
                foreach ($cambios as $permisoId => $habilitada) {
                    $modelos[$grupo]::query()->where('fuente_id', $id)->whereKey($permisoId)->update(['habilitada' => $habilitada]);
                }
            }
        });
    }
}
