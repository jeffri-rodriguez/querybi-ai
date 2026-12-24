<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Consulta extends Model
{
    protected $table = 'historial_consultas';
    public $timestamps = false;
    protected $fillable = ['empresa_id', 'usuario_id', 'fuente_id', 'pregunta_usuario', 'tipo', 'ejemplo_clave', 'sql_generado', 'sql_ejecutado', 'modelo_ia', 'metodo_ia', 'duracion_generacion_ms', 'estado', 'estado_validacion', 'mensaje_error', 'duracion_ms', 'fecha_finalizacion'];

    public function scopePropietario(Builder $query, Usuario $usuario): Builder
    {
        return $query->where('historial_consultas.empresa_id', $usuario->empresa_id)
            ->where('historial_consultas.usuario_id', $usuario->id);
    }

    public function resultado(): HasOne
    {
        return $this->hasOne(ResultadoConsulta::class, 'consulta_id');
    }

    public function fuente(): BelongsTo
    {
        return $this->belongsTo(FuenteDatos::class, 'fuente_id');
    }
}
