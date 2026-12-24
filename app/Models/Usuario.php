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

    public function accesoHabilitado(): bool
    {
        if (!$this->activo) {
            return false;
        }
        if ($this->rol === 'superadministrador') {
            return $this->empresa_id === null;
        }
        return in_array($this->rol, ['administrador', 'usuario'], true)
            && $this->empresa?->estado === 'Activo';
    }

    public function huellaSesion(): string
    {
        return hash_hmac('sha256', $this->id . "\0" . $this->email . "\0" . $this->getAuthPassword(), (string) config('app.key'));
    }

    public function getRememberTokenName()
    {
        return null;
    }
}
