<?php

namespace App\Models;

use App\Enums\TipoAlerta;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alerta extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'tipo', 'ativo', 'config'];

    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
            'config' => 'array',
            'tipo' => TipoAlerta::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
