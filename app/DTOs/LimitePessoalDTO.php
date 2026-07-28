<?php

namespace App\DTOs;

class LimitePessoalDTO
{
    public function __construct(
        public readonly ?string $limiteGlobal,
        public readonly string $totalGastoNoMes,
        public readonly string $saldoRestante,
        public readonly string $mesReferencia,
        public readonly array $limitesPorCategoria,
    ) {}

    public function toArray(): array
    {
        return [
            'limite_global' => $this->limiteGlobal,
            'total_gasto_no_mes' => $this->totalGastoNoMes,
            'saldo_restante' => $this->saldoRestante,
            'mes_referencia' => $this->mesReferencia,
            'limites_por_categoria' => $this->limitesPorCategoria,
        ];
    }
}
