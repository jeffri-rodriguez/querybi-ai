<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FuenteDatos extends Model
{
    protected $table = 'fuentes_datos';

    public const CREATED_AT = 'creacion';

    public const UPDATED_AT = 'actualizacion';

    protected $fillable = ['empresa_id', 'nombre_conexion', 'motor', 'host', 'puerto', 'nombre_bd', 'usuario_db', 'referencia_credencial', 'descripcion', 'habilitada'];

    protected $hidden = ['referencia_credencial', 'credencial_cifrada'];

    protected function casts(): array
    {
        return ['habilitada' => 'boolean', 'puerto' => 'integer', 'credencial_cifrada' => 'encrypted'];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }
}
