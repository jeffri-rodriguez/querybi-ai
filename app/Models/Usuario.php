<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Usuario extends Authenticatable
{
    protected $table = 'usuarios';

    public const CREATED_AT = 'creacion';

    public const UPDATED_AT = 'actualizacion';

    protected $hidden = ['password'];

    protected $fillable = ['empresa_id', 'nombre', 'email', 'password', 'rol', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean', 'password' => 'hashed'];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }
}
