<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TokenRecuperacion extends Model
{
    protected $table = 'tokens_recuperacion';
    protected $primaryKey = 'usuario_id';
    public $incrementing = false;
    public $timestamps = false;
    protected $fillable = ['usuario_id', 'huella', 'correo', 'creado_en', 'expira_en'];
    protected $hidden = ['huella'];

    protected function casts(): array
    {
        return ['creado_en' => 'datetime', 'expira_en' => 'datetime'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
