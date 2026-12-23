<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RelacionEsquema extends Model
{
    protected $table = 'esquema_relaciones';
    public $timestamps = false;
    protected $fillable = ['fuente_id', 'nombre_restriccion', 'posicion', 'columna_referenciada_id', 'columna_foranea_id', 'cardinalidad', 'habilitada'];

    protected function casts(): array
    {
        return ['habilitada' => 'boolean'];
    }

    public function referencia(): BelongsTo
    {
        return $this->belongsTo(ColumnaEsquema::class, 'columna_referenciada_id');
    }

    public function foranea(): BelongsTo
    {
        return $this->belongsTo(ColumnaEsquema::class, 'columna_foranea_id');
    }
}
