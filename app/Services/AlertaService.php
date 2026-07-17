<?php

namespace App\Services;

use App\Enums\TipoAlerta;
use App\Enums\TipoTransacao;
use App\Models\User;

class AlertaService
{
    public function __construct(
        private SaldoDisponivelService $saldoService,
        private LimitePessoalService $limiteService,
        private FaturaService $faturaService,
    ) {}

    public function verificar(User $user): array
    {
        $alertas = [];
        $configs = $user->alertas()->where('ativo', true)->get()->keyBy(fn ($a) => $a->tipo->value);

        $saldo = $this->saldoService->calcular($user);
        $limite = $this->limiteService->calcular($user);

        if ((float) $saldo->saldoDisponivelReal < 0) {
            $alertas[] = [
                'tipo' => TipoAlerta::SaldoNegativo->value,
                'mensagem' => 'Seu saldo disponível está negativo: R$ ' . $saldo->saldoDisponivelReal,
                'gravidade' => 'critico',
            ];
        }

        if ($limite->limiteGlobal !== null && isset($configs[TipoAlerta::LimiteProximo->value])) {
            $config = $configs[TipoAlerta::LimiteProximo->value]->config ?? [];
            $porcentagem = $config['porcentagem'] ?? 80;
            $limiteGlobal = (float) $limite->limiteGlobal;
            $gasto = (float) $limite->totalGastoNoMes;

            if ($limiteGlobal > 0 && ($gasto / $limiteGlobal) * 100 >= $porcentagem) {
                $alertas[] = [
                    'tipo' => TipoAlerta::LimiteProximo->value,
                    'mensagem' => "Você já gastou {$porcentagem}% do seu limite mensal (R$ {$limite->totalGastoNoMes} de R$ {$limite->limiteGlobal})",
                    'gravidade' => $gasto >= $limiteGlobal ? 'critico' : 'atencao',
                ];
            }
        }

        $faturas = $this->faturaService->calcularFaturaAtual($user);
        if ($faturas['total_geral'] > 0 && isset($configs[TipoAlerta::FaturaElevada->value])) {
            $config = $configs[TipoAlerta::FaturaElevada->value]->config ?? [];
            $porcentagem = $config['porcentagem'] ?? 30;
            $receitas = (float) $user->transacoes()
                ->where('tipo', TipoTransacao::Receita->value)
                ->whereMonth('data', now()->month)
                ->whereYear('data', now()->year)
                ->sum('valor');

            if ($receitas > 0 && ($faturas['total_geral'] / $receitas) * 100 > $porcentagem) {
                $alertas[] = [
                    'tipo' => TipoAlerta::FaturaElevada->value,
                    'mensagem' => "Sua fatura atual (R$ {$faturas['total_geral']}) representa mais de {$porcentagem}% da sua receita",
                    'gravidade' => 'atencao',
                ];
            }
        }

        return $alertas;
    }
}
