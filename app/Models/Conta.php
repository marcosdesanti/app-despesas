<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conta extends Model
{
    use HasFactory;

    protected $fillable = ['tipo_conta_id', 'nome', 'saldo_atual'];

    protected function casts(): array
    {
        return [
            'saldo_atual' => 'decimal:2',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'conta_user', 'conta_id', 'user_id');
    }

    public function tipoConta(): BelongsTo
    {
        return $this->belongsTo(TipoConta::class, 'tipo_conta_id');
    }

    public function transacoes(): HasMany
    {
        return $this->hasMany(Transacao::class, 'conta_id');
    }
}
