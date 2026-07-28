<?php

namespace App\Models;

use App\Enums\StatusFatura;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fatura extends Model
{
    protected $fillable = [
        'cartao_id', 'mes', 'ano', 'data_fechamento', 'data_vencimento',
        'valor_total', 'valor_pago', 'data_pagamento', 'status',
    ];

    protected function casts(): array
    {
        return [
            'data_fechamento' => 'date',
            'data_vencimento' => 'date',
            'data_pagamento' => 'date',
            'valor_total' => 'decimal:2',
            'valor_pago' => 'decimal:2',
            'mes' => 'integer',
            'ano' => 'integer',
            'status' => StatusFatura::class,
        ];
    }

    public function cartao(): BelongsTo
    {
        return $this->belongsTo(CartaoCredito::class, 'cartao_id');
    }

    public function transacoes(): HasMany
    {
        return $this->hasMany(Transacao::class, 'fatura_id');
    }

    public function scopeAbertas($query)
    {
        return $query->whereIn('status', ['aberta', 'parcial']);
    }

    public function getSaldoPendenteAttribute(): float
    {
        return max(0, $this->valor_total - $this->valor_pago);
    }

    public function isPaga(): bool
    {
        return $this->status === StatusFatura::Paga;
    }

    public function isAberta(): bool
    {
        return $this->status === StatusFatura::Aberta;
    }
}
