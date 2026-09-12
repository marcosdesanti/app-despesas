<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produto extends Model
{
    use HasFactory;

    protected $fillable = ["user_id", "nome", "ean", "codigo_interno", "categoria_produto_id", "ultimo_estabelecimento_id", "ultimo_preco", "ultima_compra_data", "imagem"];

    protected function casts(): array
    {
        return [
            "ultimo_preco" => "decimal:2",
            "ultima_compra_data" => "date",
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaProduto::class, "categoria_produto_id");
    }

    public function ultimoEstabelecimento(): BelongsTo
    {
        return $this->belongsTo(Estabelecimento::class, "ultimo_estabelecimento_id");
    }
}