<?php

namespace App\Models;

use App\Enums\StatusTransacao;
use App\Enums\TipoTransacao;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transacao extends Model
{
    use HasFactory;

    protected $table = 'transacoes';

    protected $fillable = [
        'user_id', 'conta_id', 'cartao_id', 'tipo', 'valor',
        'data', 'categoria_id', 'descricao', 'status', 'recorrente',
    ];

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'data' => 'date',
            'recorrente' => 'boolean',
            'tipo' => TipoTransacao::class,
            'status' => StatusTransacao::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function conta(): BelongsTo
    {
        return $this->belongsTo(Conta::class);
    }

    public function cartao(): BelongsTo
    {
        return $this->belongsTo(CartaoCredito::class, 'cartao_id');
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function parcelas(): HasMany
    {
        return $this->hasMany(Parcela::class);
    }

    public function isDespesaCartao(): bool
    {
        return $this->tipo === TipoTransacao::Despesa && $this->cartao_id !== null;
    }

    public function isDespesa(): bool
    {
        return $this->tipo === TipoTransacao::Despesa;
    }

    public function isReceita(): bool
    {
        return $this->tipo === TipoTransacao::Receita;
    }
}
