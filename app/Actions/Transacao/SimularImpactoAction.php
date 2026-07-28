<?php

namespace App\Actions\Transacao;

use App\Services\LimitePessoalService;
use App\Services\SaldoDisponivelService;

class SimularImpactoAction
{
    public function __construct(
        private SaldoDisponivelService $saldoService,
        private LimitePessoalService $limiteService,
    ) {}

    public function executar(array $data): array
    {
        $user = auth()->user();
        $valor = (float) $data['valor'];

        $saldoAtual = $this->saldoService->calcular($user);
        $limiteAtual = $this->limiteService->calcular($user);

        $saldoDisponivelSimulado = (float) $saldoAtual->saldoDisponivelReal - $valor;
        $limiteRestanteSimulado = $limiteAtual->limiteGlobal !== null
            ? (float) $limiteAtual->saldoRestante - $valor
            : null;

        $disponivelFinalSimulado = $limiteRestanteSimulado !== null
            ? min($saldoDisponivelSimulado, max(0, $limiteRestanteSimulado))
            : $saldoDisponivelSimulado;

        return [
            'saldo_disponivel_atual' => $saldoAtual->saldoDisponivelReal,
            'saldo_disponivel_simulado' => number_format($saldoDisponivelSimulado, 2, '.', ''),
            'limite_restante_atual' => $limiteAtual->saldoRestante,
            'limite_restante_simulado' => $limiteRestanteSimulado !== null
                ? number_format(max(0, $limiteRestanteSimulado), 2, '.', '')
                : null,
            'disponivel_final_simulado' => number_format($disponivelFinalSimulado, 2, '.', ''),
            'estoura_limite' => $limiteRestanteSimulado !== null && $limiteRestanteSimulado < 0,
        ];
    }
}
