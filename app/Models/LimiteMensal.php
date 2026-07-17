<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LimiteMensal extends Model
{
    use HasFactory;

    protected $table = 'limites_mensais';

    protected $fillable = ['user_id', 'mes_referencia', 'valor_global', 'status'];

    protected function casts(): array
    {
        return [
            'valor_global' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function limitesCategoria(): HasMany
    {
        return $this->hasMany(LimiteCategoria::class);
    }
}
