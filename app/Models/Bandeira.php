<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bandeira extends Model
{
    protected $fillable = ['nome', 'icone'];

    public function cartoesCredito(): HasMany
    {
        return $this->hasMany(CartaoCredito::class);
    }
}
