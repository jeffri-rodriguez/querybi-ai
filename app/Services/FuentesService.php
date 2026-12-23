<?php

namespace App\Services;

use App\Models\FuenteDatos;
use App\Models\TablaEsquema;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;

class FuentesService
{
    public function listar(Usuario $usuario, string $buscar = '', string $estado = 'todos'): array
    {
        $consulta = FuenteDatos::query()->where('empresa_id', $usuario->empresa_id)
            ->select('id', 'nombre_conexion as nombre', 'motor', 'nombre_bd as base', 'habilitada');
        if ($buscar !== '') {
            $texto = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $buscar) . '%';
            $consulta->where(function ($q) use ($texto) {
                $q->whereRaw("nombre_conexion LIKE ? ESCAPE '!'", [$texto])
                    ->orWhereRaw("host LIKE ? ESCAPE '!'", [$texto])
                    ->orWhereRaw("nombre_bd LIKE ? ESCAPE '!'", [$texto]);
            });
        }
        if ($estado !== 'todos') {
            $consulta->where('habilitada', $estado === 'habilitadas');
        }
        return $consulta->orderBy('nombre_conexion')->orderBy('id')->get()
            ->map(fn (FuenteDatos $fuente) => $fuente->getAttributes())->all();
    }

    public function buscar(Usuario $usuario, int $id, bool $bloquear = false): ?array
    {
        $consulta = FuenteDatos::query()->where('empresa_id', $usuario->empresa_id)->whereKey($id)
            ->select('id', 'nombre_conexion as nombre', 'motor', 'host as servidor', 'puerto', 'nombre_bd as base',
                'usuario_db as usuario', 'descripcion', 'habilitada', 'referencia_credencial', 'creacion', 'actualizacion')
            ->selectRaw('credencial_cifrada IS NOT NULL AS credencial_guardada');
        if ($bloquear) {
            $consulta->lockForUpdate();
        }
        return $consulta->first()?->getAttributes();
    }

    public function contexto(Usuario $usuario): array
    {
        if ($usuario->empresa_id === null) {
            return [];
        }
        return FuenteDatos::query()->where('empresa_id', $usuario->empresa_id)
            ->orderBy('nombre_conexion')->orderBy('id')->get(['id', 'nombre_conexion', 'habilitada'])
            ->map(fn (FuenteDatos $fuente) => ['id' => (string) $fuente->id,
                'nombre' => $fuente->nombre_conexion, 'habilitada' => $fuente->habilitada])->all();
    }

    public function total(Usuario $usuario): int
    {
        return FuenteDatos::query()->where('empresa_id', $usuario->empresa_id)->count();
    }

    public function tablas(Usuario $usuario, int $id): array
    {
        return TablaEsquema::query()->join('fuentes_datos as f', 'f.id', '=', 'esquema_tablas.fuente_id')
            ->where('f.id', $id)->where('f.empresa_id', $usuario->empresa_id)
            ->select('esquema_tablas.id', 'nombre_tabla')->withCount('columnas as campos')
            ->orderBy('nombre_tabla')->get()->map(fn (TablaEsquema $tabla) => $tabla->getAttributes())->all();
    }

    public function validar(array $datos): string
    {
        $nombre = mb_strlen($datos['nombre']);
        if ($nombre < 2 || $nombre > 80) return 'El nombre debe tener entre 2 y 80 caracteres.';
        if (!in_array($datos['motor'], ['MySQL', 'MariaDB'], true)) return 'Selecciona un motor válido.';
        if (!preg_match('/^[a-zA-Z0-9_.:\[\]-]{1,255}$/D', $datos['servidor'])) {
            return 'Escribe un servidor válido, sin espacios, rutas ni punto y coma.';
        }
        if (filter_var($datos['puerto'], FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 65535]]) === false) {
            return 'El puerto debe ser un número entero entre 1 y 65535.';
        }
        if (!preg_match('/^[a-zA-Z0-9_]{1,64}$/D', $datos['base'])) {
            return 'La base debe tener entre 1 y 64 letras, números o guiones bajos.';
        }
        $usuario = mb_strlen($datos['usuario']);
        if ($usuario < 1 || $usuario > 128 || preg_match('/[\x00-\x1F\x7F]/', $datos['usuario'])) {
            return 'Escribe un usuario de conexión válido de hasta 128 caracteres.';
        }
        return mb_strlen($datos['descripcion']) > 400 ? 'La descripción admite hasta 400 caracteres.' : '';
    }

    public function guardar(Usuario $usuario, array $datos, ?int $id, #[\SensitiveParameter] ?string $claveConexion = null,
        bool $retirarCredencial = false): int
    {
        return DB::transaction(function () use ($usuario, $datos, $id, $claveConexion, $retirarCredencial) {
            $fuente = $id === null ? new FuenteDatos(['empresa_id' => $usuario->empresa_id])
                : FuenteDatos::query()->where('empresa_id', $usuario->empresa_id)->lockForUpdate()->findOrFail($id);
            if ($id !== null) {
                foreach (['motor' => 'motor', 'host' => 'servidor', 'puerto' => 'puerto', 'nombre_bd' => 'base', 'usuario_db' => 'usuario'] as $campo => $entrada) {
                    if ((string) $fuente->{$campo} !== (string) $datos[$entrada]) {
                        $fuente->referencia_credencial = null;
                        $fuente->credencial_cifrada = null;
                        break;
                    }
                }
            }
            if ($retirarCredencial) {
                $fuente->credencial_cifrada = null;
                $fuente->referencia_credencial = null;
            } elseif ($claveConexion !== null) {
                $fuente->credencial_cifrada = $claveConexion;
                $fuente->referencia_credencial = null;
            }
            $fuente->fill(['nombre_conexion' => $datos['nombre'], 'motor' => $datos['motor'],
                'host' => $datos['servidor'], 'puerto' => (int) $datos['puerto'], 'nombre_bd' => $datos['base'],
                'usuario_db' => $datos['usuario'], 'descripcion' => $datos['descripcion'], 'habilitada' => $datos['habilitada']]);
            $fuente->save();
            return $fuente->id;
        });
    }
}
