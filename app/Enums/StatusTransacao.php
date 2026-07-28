<?php

namespace App\Enums;

enum StatusTransacao: string
{
    case Pendente = 'pendente';
    case Pago = 'pago';
}
