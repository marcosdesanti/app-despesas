<?php

namespace App\Enums;

enum FormaPagamento: string
{
    case Credito = 'credito';
    case Debito = 'debito';
    case Dinheiro = 'dinheiro';
    case Pix = 'pix';
    case Transferencia = 'transferencia';
}
