<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategoriaProduto extends Model
{
    use HasFactory;

    protected $fillable = ["user_id", "nome", "icone", "cor"];
    protected $table = "categorias_produto";

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function produtos(): HasMany { return $this->hasMany(Produto::class, "categoria_produto_id"); }
}
