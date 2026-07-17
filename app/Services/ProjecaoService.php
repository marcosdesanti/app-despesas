<?php

namespace App\Services;

use App\Models\User;

class ProjecaoService
{
    public function __construct(
        private SaldoDisponivelService $saldoService,
        private FaturaService $faturaService,
    ) {}

    public function projetar(User $user, int $meses = 6): array
    {
        $projecao = [];

        for ($i = 0; $i < $meses; $i++) {
            $mesReferencia = now()->addMonths($i)->format('Y-m');
            $saldo = $this->saldoService->calcular($user, $mesReferencia);

            $projecao[] = [
                'mes_referencia' => $mesReferencia,
                'saldo_projetado' => $saldo->saldoDisponivelReal,
                'receitas' => $saldo->totalReceitasPrevistas,
                'despesas_fixas' => $saldo->totalDespesasFixas,
                'fatura' => number_format(
                    (float) $saldo->totalFaturaAtual + (float) $saldo->totalFaturaFutura,
                    2, '.', ''
                ),
            ];
        }

        return $projecao;
    }
}
