<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LimiteCategoria extends Model
{
    use HasFactory;

    protected $table = 'limites_categoria';

    protected $fillable = ['limite_mensal_id', 'categoria_id', 'valor_limite'];

    protected function casts(): array
    {
        return [
            'valor_limite' => 'decimal:2',
        ];
    }

    public function limiteMensal(): BelongsTo
    {
        return $this->belongsTo(LimiteMensal::class);
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }
}
