<?php

namespace App\Enums;

enum TipoAlerta: string
{
    case LimiteProximo = 'limite_proximo';
    case SaldoNegativo = 'saldo_negativo';
    case FaturaElevada = 'fatura_elevada';
    case OrcamentoEstourado = 'orcamento_estourado';
    case CategoriaExcessiva = 'categoria_excessiva';
}
