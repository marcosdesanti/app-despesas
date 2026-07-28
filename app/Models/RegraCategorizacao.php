<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegraCategorizacao extends Model
{
    protected $table = "regras_categorizacao";

    protected $fillable = [
        "user_id", "palavra_chave", "categoria_produto_id",
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaProduto::class, "categoria_produto_id");
    }
}