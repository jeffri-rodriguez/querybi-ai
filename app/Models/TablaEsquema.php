<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TablaEsquema extends Model
{
    protected $table = 'esquema_tablas';
    public $timestamps = false;
    protected $fillable = ['fuente_id', 'nombre_tabla', 'descripcion_tabla', 'habilitada'];

    protected function casts(): array
    {
        return ['habilitada' => 'boolean'];
    }

    public function columnas(): HasMany
    {
        return $this->hasMany(ColumnaEsquema::class, 'tabla_id')->orderBy('id');
    }
}
