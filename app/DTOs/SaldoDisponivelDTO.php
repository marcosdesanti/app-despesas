<?php

namespace App\DTOs;

class SaldoDisponivelDTO
{
    public function __construct(
        public readonly string $saldoDisponivelReal,
        public readonly string $saldoContas,
        public readonly string $totalReceitasPrevistas,
        public readonly string $totalDespesasFixas,
        public readonly string $totalFaturaAtual,
        public readonly string $totalFaturaFutura,
        public readonly string $dataCalculo,
    ) {}

    public function toArray(): array
    {
        return [
            'saldo_disponivel_real' => $this->saldoDisponivelReal,
            'saldo_contas' => $this->saldoContas,
            'total_receitas_previstas' => $this->totalReceitasPrevistas,
            'total_despesas_fixas' => $this->totalDespesasFixas,
            'total_fatura_atual' => $this->totalFaturaAtual,
            'total_fatura_futura' => $this->totalFaturaFutura,
            'data_calculo' => $this->dataCalculo,
        ];
    }
}
