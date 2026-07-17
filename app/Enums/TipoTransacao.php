<?php

namespace App\Enums;

enum TipoTransacao: string
{
    case Receita = 'receita';
    case Despesa = 'despesa';
}
