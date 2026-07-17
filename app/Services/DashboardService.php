<?php

namespace App\Services;

use App\DTOs\DashboardDTO;
use App\Models\User;

class DashboardService
{
    public function __construct(
        private SaldoDisponivelService $saldoService,
        private LimitePessoalService $limiteService,
        private FaturaService $faturaService,
        private ProjecaoService $projecaoService,
        private AlertaService $alertaService,
    ) {}

    public function obterDados(User $user): DashboardDTO
    {
        $saldo = $this->saldoService->calcular($user);
        $limite = $this->limiteService->calcular($user);
        $faturaAtual = $this->faturaService->calcularFaturaAtual($user);
        $faturaFutura = $this->faturaService->calcularFaturaFutura($user);
        $projecao = $this->projecaoService->projetar($user, 3);
        $alertas = $this->alertaService->verificar($user);

        $gastosPorCategoria = $user->transacoes()
            ->selectRaw('categoria_id, SUM(valor) as total')
            ->where('tipo', 'despesa')
            ->whereMonth('data', now()->month)
            ->whereYear('data', now()->year)
            ->groupBy('categoria_id')
            ->with('categoria')
            ->get()
            ->map(fn ($t) => [
                'categoria' => $t->categoria?->nome ?? 'Sem categoria',
                'total' => (float) $t->total,
            ])
            ->sortByDesc('total')
            ->take(5)
            ->values()
            ->toArray();

        $disponivelFinal = (float) $saldo->saldoDisponivelReal;
        if ($limite->limiteGlobal !== null) {
            $disponivelFinal = min(
                (float) $saldo->saldoDisponivelReal,
                (float) $limite->saldoRestante
            );
        }

        return new DashboardDTO(
            saldoDisponivel: $saldo->toArray(),
            limitePessoal: $limite->toArray(),
            faturas: [
                'atual' => $faturaAtual,
                'futura' => $faturaFutura,
            ],
            gastosPorCategoria: $gastosPorCategoria,
            projecao: $projecao,
            alertas: $alertas,
            disponivelFinal: number_format($disponivelFinal, 2, '.', ''),
        );
    }
}
