<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NfcePreview extends Model
{
    use HasFactory;

    protected $table = 'nfce_previews';

    protected $fillable = [
        'user_id', 'token', 'estabelecimento_json', 'itens_json',
        'chave_acesso', 'valor_total', 'forma_pagamento', 'data_expiracao', 'status', 'error_message',
    ];

    protected function casts(): array
    {
        return [
            'estabelecimento_json' => 'array',
            'itens_json' => 'array',
            'valor_total' => 'decimal:2',
            'data_expiracao' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isProcessing(): bool
    {
        return $this->status === 'processing';
    }

    public function isExpired(): bool
    {
        return $this->status === 'expired' || $this->data_expiracao->isPast();
    }

    public function isError(): bool
    {
        return $this->status === 'error';
    }
}
