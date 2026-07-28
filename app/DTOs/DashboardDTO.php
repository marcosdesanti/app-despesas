<?php

namespace App\DTOs;

class DashboardDTO
{
    public function __construct(
        public readonly array $saldoDisponivel,
        public readonly array $limitePessoal,
        public readonly array $faturas,
        public readonly array $gastosPorCategoria,
        public readonly array $projecao,
        public readonly array $alertas,
        public readonly string $disponivelFinal,
    ) {}

    public function toArray(): array
    {
        return [
            'saldo_disponivel' => $this->saldoDisponivel,
            'limite_pessoal' => $this->limitePessoal,
            'faturas' => $this->faturas,
            'gastos_por_categoria' => $this->gastosPorCategoria,
            'projecao' => $this->projecao,
            'alertas' => $this->alertas,
            'disponivel_final' => $this->disponivelFinal,
        ];
    }
}
