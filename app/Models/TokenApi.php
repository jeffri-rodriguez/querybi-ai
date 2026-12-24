<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TokenApi extends Model
{
    protected $table = 'tokens_api';
    public $timestamps = false;
    protected $fillable = ['usuario_id', 'huella', 'creado_en', 'expira_en'];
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
