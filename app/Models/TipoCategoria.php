<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TipoCategoria extends Model
{
    protected $table = 'tipos_categoria';

    protected $fillable = ['nome', 'slug', 'descricao', 'protegido', 'ordem'];

    protected static function booted(): void
    {
        static::deleting(function (self $tipo) {
            if ($tipo->protegido) {
                return false;
            }
        });
    }

    public function scopeOrdenados(Builder $query): Builder
    {
        return $query->orderBy('ordem');
    }
}
