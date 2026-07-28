<?php

namespace App\Enums;

enum StatusFatura: string
{
    case Aberta = 'aberta';
    case Paga = 'paga';
    case Parcial = 'parcial';
}
