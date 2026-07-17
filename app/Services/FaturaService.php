<?php

namespace App\Services;

use App\Enums\TipoTransacao;
use App\Models\User;

class FaturaService
{
    public function calcularFaturaAtual(User $user): array
    {
        $faturas = [];
        $totalGeral = 0;

        foreach ($user->cartoesCredito as $cartao) {
            $fechamento = $cartao->dia_fechamento;
            $hoje = now()->day;
            $mes = now()->month;
            $ano = now()->year;

            if ($hoje > $fechamento) {
                $inicio = now()->setDate($ano, $mes, $fechamento + 1)->startOfDay();
                $fim = now()->setDate($ano, $mes + 1, $fechamento)->endOfDay();
                $mesFatura = now()->setDate($ano, $mes + 1, 1)->format('Y-m');
            } else {
                $inicio = now()->setDate($ano, $mes - 1, $fechamento + 1)->startOfDay();
                $fim = now()->setDate($ano, $mes, $fechamento)->endOfDay();
                $mesFatura = now()->format('Y-m');
            }

            $valor = (float) $user->transacoes()
                ->where('cartao_id', $cartao->id)
                ->where('tipo', TipoTransacao::Despesa)
                ->whereBetween('data', [$inicio, $fim])
                ->sum('valor');

            $faturas[] = [
                'cartao_id' => $cartao->id,
                'cartao_nome' => $cartao->nome,
                'valor' => $valor,
                'mes_referencia' => $mesFatura,
                'dia_vencimento' => $cartao->dia_vencimento,
                'limite' => (float) $cartao->limite,
                'limite_disponivel' => (float) $cartao->limite - $valor,
            ];

            $totalGeral += $valor;
        }

        return [
            'faturas' => $faturas,
            'total_geral' => $totalGeral,
        ];
    }

    public function calcularFaturaFutura(User $user): array
    {
        $totalParcelas = 0;
        $detalhes = [];

        foreach ($user->cartoesCredito as $cartao) {
            foreach ($cartao->transacoes as $transacao) {
                $parcelasFuturas = $transacao->parcelas()
                    ->where('data_vencimento', '>', now())
                    ->get();

                foreach ($parcelasFuturas as $parcela) {
                    $totalParcelas += (float) $parcela->valor;
                    $detalhes[] = [
                        'transacao_descricao' => $transacao->descricao,
                        'parcela' => $parcela->numero_parcela . '/' . $parcela->total_parcelas,
                        'valor' => (float) $parcela->valor,
                        'vencimento' => $parcela->data_vencimento->format('Y-m-d'),
                    ];
                }
            }
        }

        return [
            'total_parcelas_futuras' => $totalParcelas,
            'detalhes' => $detalhes,
        ];
    }
}
