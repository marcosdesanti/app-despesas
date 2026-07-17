<?php

namespace App\Observers;

use App\Models\Transacao;

class TransacaoObserver
{
    public function created(Transacao $transacao): void
    {
        if ($transacao->conta_id) {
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
}
