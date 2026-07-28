<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Compra extends Model
{
    protected $fillable = [
        "user_id", "estabelecimento_id", "transacao_id",
        "data_compra", "valor_total", "desconto",
        "forma_pagamento", "chave_acesso_nfce",
    ];

    protected function casts(): array
    {
        return [
            "data_compra" => "date",
            "valor_total" => "decimal:2",
            "desconto" => "decimal:2",
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function estabelecimento(): BelongsTo
    {
        return $this->belongsTo(Estabelecimento::class);
    }

    public function transacao(): BelongsTo
    {
        return $this->belongsTo(Transacao::class);
    }

    public function itens(): HasMany
    {
        return $this->hasMany(CompraItem::class);
    }
}