<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TipoConta extends Model
{
    protected $table = 'tipos_conta';

    protected $fillable = ['nome', 'slug', 'icone', 'descricao', 'sistema', 'permite_agrupamento'];

    protected static function booted(): void
    {
        static::deleting(function (self $tipo) {
            if ($tipo->sistema) {
                return false;
            }
        });
    }

    public function scopeOrdenados(Builder $query): Builder
    {
        return $query->orderBy('nome');
    }
}
