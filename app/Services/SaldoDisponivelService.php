<?php

namespace App\Services;

use App\DTOs\SaldoDisponivelDTO;
use App\Enums\StatusTransacao;
use App\Enums\TipoTransacao;
use App\Models\User;

class SaldoDisponivelService
{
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

        $faturaAtual = $this->calcularFaturaAtual($user);

        $faturaFutura = $this->calcularFaturaFutura($user, $mes);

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

    private function calcularFaturaAtual(User $user): float
    {
        $total = 0;
        foreach ($user->cartoesCredito as $cartao) {
            $fechamento = $cartao->dia_fechamento;
            $hoje = now()->day;
            $mes = now()->month;
            $ano = now()->year;

            if ($hoje > $fechamento) {
                $inicio = now()->setDate($ano, $mes, $fechamento + 1)->startOfDay();
                $fim = now()->setDate($ano, $mes + 1, $fechamento)->endOfDay();
            } else {
                $inicio = now()->setDate($ano, $mes - 1, $fechamento + 1)->startOfDay();
                $fim = now()->setDate($ano, $mes, $fechamento)->endOfDay();
            }

            $total += (float) $user->transacoes()
                ->where('cartao_id', $cartao->id)
                ->where('tipo', TipoTransacao::Despesa->value)
                ->whereBetween('data', [$inicio, $fim])
                ->sum('valor');
        }
        return $total;
    }

    private function calcularFaturaFutura(User $user, string $mesReferencia): float
    {
        $ano = (int) substr($mesReferencia, 0, 4);
        $mes = (int) substr($mesReferencia, 5, 2);

        $total = 0;
        foreach ($user->cartoesCredito as $cartao) {
            foreach ($cartao->transacoes as $transacao) {
                foreach ($transacao->parcelas as $parcela) {
                    if ($parcela->data_vencimento->year === $ano && $parcela->data_vencimento->month === $mes) {
                        $total += (float) $parcela->valor;
                    }
                }
            }
        }
        return $total;
    }
}
