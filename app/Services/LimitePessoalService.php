<?php

namespace App\Services;

use App\DTOs\LimitePessoalDTO;
use App\Enums\TipoTransacao;
use App\Models\LimiteMensal;
use App\Models\User;

class LimitePessoalService
{
    public function calcular(User $user, ?string $mesReferencia = null): LimitePessoalDTO
    {
        $mes = $mesReferencia ?? now()->format('Y-m');

        $limite = LimiteMensal::where('user_id', $user->id)
            ->where('mes_referencia', $mes)
            ->where('status', 'ativo')
            ->first();

        $totalGasto = (float) $user->transacoes()
            ->where('tipo', TipoTransacao::Despesa)
            ->whereMonth('data', (int) substr($mes, 5, 2))
            ->whereYear('data', (int) substr($mes, 0, 4))
            ->sum('valor');

        $limitesPorCategoria = [];
        if ($limite) {
            foreach ($limite->limitesCategoria as $lc) {
                $categoria = $lc->categoria;

                $gasto = $categoria && $categoria->isSintetica()
                    ? $categoria->totalAgregado(
                        (int) substr($mes, 5, 2),
                        (int) substr($mes, 0, 4),
                        $user->id,
                    )
                    : (float) $user->transacoes()
                        ->where('categoria_id', $lc->categoria_id)
                        ->whereMonth('data', (int) substr($mes, 5, 2))
                        ->whereYear('data', (int) substr($mes, 0, 4))
                        ->sum('valor');

                $limitesPorCategoria[] = [
                    'categoria' => $lc->categoria?->nome ?? 'Removida',
                    'categoria_id' => $lc->categoria_id,
                    'limite' => (float) $lc->valor_limite,
                    'gasto' => $gasto,
                    'restante' => (float) $lc->valor_limite - $gasto,
                ];
            }
        }

        return new LimitePessoalDTO(
            limiteGlobal: $limite ? number_format((float) $limite->valor_global, 2, '.', '') : null,
            totalGastoNoMes: number_format($totalGasto, 2, '.', ''),
            saldoRestante: $limite
                ? number_format(max(0, (float) $limite->valor_global - $totalGasto), 2, '.', '')
                : '0.00',
            mesReferencia: $mes,
            limitesPorCategoria: $limitesPorCategoria,
        );
    }
}
