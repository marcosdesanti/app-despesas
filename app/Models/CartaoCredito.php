<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CartaoCredito extends Model
{
    use HasFactory;

    protected $table = 'cartoes_credito';

    protected $fillable = ['bandeira_id', 'nome', 'limite', 'dia_fechamento', 'dia_vencimento', 'vencimento'];

    protected function casts(): array
    {
        return [
            'limite' => 'decimal:2',
            'dia_fechamento' => 'integer',
            'dia_vencimento' => 'integer',
            'vencimento' => 'date',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'cartao_user', 'cartao_id', 'user_id');
    }

    public function bandeira(): BelongsTo
    {
        return $this->belongsTo(Bandeira::class);
    }

    public function transacoes(): HasMany
    {
        return $this->hasMany(Transacao::class, 'cartao_id');
    }

    public function faturas(): HasMany
    {
        return $this->hasMany(Fatura::class, 'cartao_id');
    }
}
