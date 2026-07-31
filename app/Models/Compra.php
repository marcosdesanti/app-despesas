<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Compra extends Model
{
    protected $fillable = [
        "user_id", "estabelecimento_id", "conta_id", "transacao_id",
        "data_compra", "valor_total",
        "chave_acesso_nfce",
        "status",
    ];

    protected function casts(): array
    {
        return [
            "data_compra" => "date",
            "valor_total" => "decimal:2",
            "status" => "string",
        ];
    }

    public function scopeRascunho($q) { $q->where("status", "rascunho"); }
    public function scopeConfirmada($q) { $q->where("status", "confirmada"); }
    public function scopeBloqueada($q) { $q->where("status", "bloqueada"); }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function estabelecimento(): BelongsTo
    {
        return $this->belongsTo(Estabelecimento::class);
    }

    public function conta(): BelongsTo
    {
        return $this->belongsTo(Conta::class);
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