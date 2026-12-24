<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResultadoConsulta extends Model
{
    protected $table = 'resultados_consulta';
    protected $primaryKey = 'consulta_id';
    public $incrementing = false;
    public $timestamps = false;
    protected $fillable = ['consulta_id', 'columnas', 'filas', 'filas_guardadas', 'truncado'];

    protected function casts(): array
    {
        return ['columnas' => 'array', 'filas' => 'array', 'truncado' => 'boolean'];
    }
}
