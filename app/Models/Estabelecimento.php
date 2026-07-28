<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Estabelecimento extends Model
{
    use HasFactory;

    protected $fillable = ["nome", "nome_fiscal", "cnpj", "endereco"];

    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class);
    }
}