<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EvaluacionIa extends Model
{
    protected $table = 'evaluaciones_ia';
    public $timestamps = false;
    protected $fillable = ['consulta_id', 'caso_clave', 'version_casos', 'metodo', 'modelo', 'version_prompt',
        'sql_valido', 'exactitud', 'generacion_ms', 'ejecucion_ms', 'traza'];

    protected function casts(): array
    {
        return ['sql_valido' => 'boolean', 'exactitud' => 'boolean', 'traza' => 'array'];
    }
}
