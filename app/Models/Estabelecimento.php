<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Estabelecimento extends Model
{
    use HasFactory;

    protected $fillable = ["nome", "nome_fiscal", "cnpj", "endereco", "telefone", "ultima_compra_data"];

    protected function casts(): array
    {
        return [
            "ultima_compra_data" => "date",
        ];
    }

    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class);
    }
}