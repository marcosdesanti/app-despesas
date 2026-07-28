<?php

namespace App\Services;

use App\DTOs\SaldoDisponivelDTO;
use App\Enums\StatusTransacao;
use App\Enums\TipoTransacao;
use App\Models\User;

class SaldoDisponivelService
{
    public function __construct(private FaturaService $faturaService) {}

    public function calcular(User $user, ?string $mesReferencia = null): SaldoDisponivelDTO
    {
        $mes = $mesReferencia ?? now()->format('Y-m');

        $saldoContas = (float) $user->contas()->sum('saldo_atual');

        $receitasPrevistas = (float) $user->transacoes()
            ->where('tipo', TipoTransacao::Receita->value)
            ->where('status', StatusTransacao::Pendente->value)
            ->whereMonth('data', (int) substr($mes, 5, 2))
            ->whereYear('data', (int) substr($mes, 0, 4))
            ->sum('valor');

        $despesasFixas = (float) $user->transacoes()
            ->where('tipo', TipoTransacao::Despesa->value)
            ->where('recorrente', true)
            ->whereMonth('data', (int) substr($mes, 5, 2))
            ->whereYear('data', (int) substr($mes, 0, 4))
            ->sum('valor');

        $faturaAtual = $this->faturaService->calcularFaturaAtual($user);

        $faturaFutura = $this->faturaService->calcularFaturaFutura($user, $mes);

        $saldoDisponivel = $saldoContas + $receitasPrevistas - $despesasFixas - $faturaAtual - $faturaFutura;

        return new SaldoDisponivelDTO(
            saldoDisponivelReal: number_format($saldoDisponivel, 2, '.', ''),
            saldoContas: number_format($saldoContas, 2, '.', ''),
            totalReceitasPrevistas: number_format($receitasPrevistas, 2, '.', ''),
            totalDespesasFixas: number_format($despesasFixas, 2, '.', ''),
            totalFaturaAtual: number_format($faturaAtual, 2, '.', ''),
            totalFaturaFutura: number_format($faturaFutura, 2, '.', ''),
            dataCalculo: now()->toIso8601String(),
        );
    }
}
