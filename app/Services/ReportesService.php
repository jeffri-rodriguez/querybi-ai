<?php

namespace App\Services;

use App\Models\Consulta;
use App\Models\Reporte;
use App\Models\Usuario;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ReportesService
{
    public function __construct(private ConsultasService $consultas) {}

    private function alcance(Usuario $usuario): Builder
    {
        return Reporte::query()->whereHas('consulta', fn ($q) => $q->propietario($usuario));
    }

    public function listar(Usuario $usuario): array
    {
        return $this->alcance($usuario)->with('consulta.fuente')->orderByDesc('creacion')->orderByDesc('id')->get()
            ->map(fn (Reporte $reporte) => $reporte->getAttributes() + ['fuente' => $reporte->consulta->fuente->nombre_conexion])->all();
    }

    public function abrir(Usuario $usuario, int $id): array
    {
        $reporte = $this->alcance($usuario)->with(['consulta.fuente', 'consulta.resultado'])->find($id);
        if (!$reporte || !$reporte->consulta->resultado) {
            throw new DomainException('El reporte solicitado no está disponible en tu cuenta.', 404);
        }
        return $reporte->getAttributes() + [
            'estado_validacion' => $reporte->consulta->estado_validacion,
            'metodo_ia' => $reporte->consulta->metodo_ia,
            'fuente' => $reporte->consulta->fuente->nombre_conexion,
        ] + $reporte->consulta->resultado->toArray();
    }

    public function guardar(Usuario $usuario, int $id): int
    {
        return DB::transaction(function () use ($usuario, $id) {
            $origen = Consulta::query()->propietario($usuario)->lockForUpdate()->find($id);
            if (!$origen) {
                throw new DomainException('La consulta solicitada no está disponible en tu historial.', 404);
            }
            $existente = Reporte::query()->where('consulta_id', $id)->value('id');
            if ($existente !== null) {
                return (int) $existente;
            }
            if ($origen->estado !== 'Completada') {
                throw new DomainException('Elige una consulta completada con filas para guardar un reporte.', 422);
            }
            $ejemplo = $origen->tipo === 'ejemplo' ? ($this->consultas->ejemplos()[$origen->ejemplo_clave ?? ''] ?? null) : null;
            $resultado = $origen->resultado;
            if ($resultado === null && $origen->estado_validacion === 'No aplica' && $ejemplo && $ejemplo['filas']) {
                $this->consultas->guardarResultado($id, $ejemplo['columnas'], $ejemplo['filas']);
            } elseif (!$resultado || $resultado->filas_guardadas < 1) {
                throw new DomainException('La consulta no tiene filas disponibles para un reporte.', 422);
            }
            return Reporte::create(['consulta_id' => $id,
                'titulo' => $ejemplo['titulo'] ?? mb_substr($origen->pregunta_usuario, 0, 150)])->id;
        });
    }

    public function editar(Usuario $usuario, int $id, string $titulo, string $descripcion): void
    {
        $this->actualizar($usuario, $id, ['titulo' => $titulo, 'descripcion' => $descripcion === '' ? null : $descripcion]);
    }

    public function actualizar(Usuario $usuario, int $id, array $datos): void
    {
        $reporte = $this->alcance($usuario)->find($id);
        if (!$reporte) throw new DomainException('El reporte solicitado no está disponible en tu cuenta.', 404);
        $reporte->update(array_intersect_key($datos, ['titulo' => true, 'descripcion' => true]));
    }

    public function eliminar(Usuario $usuario, int $id): void
    {
        if ($this->alcance($usuario)->whereKey($id)->delete() !== 1) {
            throw new DomainException('El reporte solicitado no está disponible en tu cuenta.', 404);
        }
    }
}
