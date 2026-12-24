<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ColumnaEsquema extends Model
{
    protected $table = 'esquema_columnas';
    public $timestamps = false;
    protected $fillable = ['fuente_id', 'tabla_id', 'nombre_columna', 'tipo_dato', 'permite_nulos', 'es_clave_primaria', 'es_clave_foranea', 'descripcion', 'habilitada'];

    protected function casts(): array
    {
        return ['permite_nulos' => 'boolean', 'es_clave_primaria' => 'boolean', 'es_clave_foranea' => 'boolean', 'habilitada' => 'boolean'];
    }

    public function tabla(): BelongsTo
    {
        return $this->belongsTo(TablaEsquema::class, 'tabla_id');
    }
}
