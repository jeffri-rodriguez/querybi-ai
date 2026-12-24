<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Empresa extends Model
{
    protected $table = 'empresas';

    public const CREATED_AT = 'creacion';

    public const UPDATED_AT = 'actualizacion';

    protected $fillable = ['nombre_empresa', 'correo_contacto', 'ruc', 'estado'];

    public function usuarios(): HasMany
    {
        return $this->hasMany(Usuario::class, 'empresa_id');
    }

    public function fuentes(): HasMany
    {
        return $this->hasMany(FuenteDatos::class, 'empresa_id');
    }
}
