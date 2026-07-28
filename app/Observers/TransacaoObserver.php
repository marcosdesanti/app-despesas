<?php

namespace App\Observers;

use App\Models\Fatura;
use App\Models\Transacao;
use App\Services\FaturaService;

class TransacaoObserver
{
    public function __construct(private FaturaService $faturaService) {}

    public function created(Transacao $transacao): void
    {
        $this->atualizarSaldoConta($transacao);
        $this->faturaService->atualizarVinculoTransacao($transacao);
    }

    public function updated(Transacao $transacao): void
    {
        $changed = $transacao->getDirty();

        if (array_key_exists('cartao_id', $changed) || array_key_exists('valor', $changed) || array_key_exists('tipo', $changed)) {
            $originalFaturaId = $transacao->getOriginal('fatura_id');

            if ($originalFaturaId && $originalFaturaId !== $transacao->fatura_id) {
                $originalFatura = Fatura::find($originalFaturaId);
                if ($originalFatura) {
                    $this->faturaService->recalcularValorTotal($originalFatura);
                }
            }

            $this->faturaService->atualizarVinculoTransacao($transacao);
        }
    }

    public function deleted(Transacao $transacao): void
    {
        $this->faturaService->removerVinculoTransacao($transacao);
    }

    private function atualizarSaldoConta(Transacao $transacao): void
    {
        if (! $transacao->conta_id) {
            return;
        }

        $tipo = $transacao->tipo instanceof \BackedEnum ? $transacao->tipo->value : $transacao->tipo;
        $status = $transacao->status instanceof \BackedEnum ? $transacao->status->value : $transacao->status;

        if ($tipo === 'despesa' && $status === 'pago') {
            $transacao->conta->decrement('saldo_atual', $transacao->valor);
        }

        if ($tipo === 'receita' && $status === 'pago') {
            $transacao->conta->increment('saldo_atual', $transacao->valor);
        }
    }
}
