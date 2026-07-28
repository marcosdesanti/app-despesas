<?php

namespace App\Services;

use App\Enums\StatusFatura;
use App\Enums\TipoTransacao;
use App\Models\CartaoCredito;
use App\Models\Fatura;
use App\Models\Transacao;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class FaturaService
{
    public function gerarOuBuscar(CartaoCredito $cartao, Carbon $dataCompra): Fatura
    {
        $fechamento = $cartao->dia_fechamento;
        $diaCompra = (int) $dataCompra->format('d');

        if ($diaCompra <= $fechamento) {
            $mes = (int) $dataCompra->format('m');
            $ano = (int) $dataCompra->format('Y');
        } else {
            $proximo = $dataCompra->copy()->addMonthNoOverflow();
            $mes = (int) $proximo->format('m');
            $ano = (int) $proximo->format('Y');
        }

        $dataFechamento = Carbon::create($ano, $mes, $fechamento)->endOfDay();
        $dataVencimento = Carbon::create($ano, $mes, $cartao->dia_vencimento)->endOfDay();

        return Fatura::firstOrCreate(
            ['cartao_id' => $cartao->id, 'mes' => $mes, 'ano' => $ano],
            [
                'data_fechamento' => $dataFechamento,
                'data_vencimento' => $dataVencimento,
                'valor_total' => 0,
                'status' => StatusFatura::Aberta,
            ]
        );
    }

    public function recalcularValorTotal(Fatura $fatura): Fatura
    {
        $total = (float) $fatura->transacoes()
            ->where('tipo', TipoTransacao::Despesa)
            ->sum('valor');

        $fatura->update([
            'valor_total' => $total,
            'status' => $this->determinarStatus($fatura->fresh() ?? $fatura, $total),
        ]);

        return $fatura->fresh();
    }

    private function determinarStatus(Fatura $fatura, float $totalRecalculado): StatusFatura
    {
        $pago = (float) $fatura->valor_pago;

        if ($pago <= 0 || $totalRecalculado <= 0) {
            return StatusFatura::Aberta;
        }

        if ($pago >= $totalRecalculado) {
            return StatusFatura::Paga;
        }

        return StatusFatura::Parcial;
    }

    public function atualizarVinculoTransacao(Transacao $transacao): void
    {
        if (! $transacao->cartao_id || ! $transacao->isDespesa()) {
            return;
        }

        $cartao = $transacao->cartao;
        $data = $transacao->data instanceof Carbon ? $transacao->data : Carbon::parse($transacao->data);

        $fatura = $this->gerarOuBuscar($cartao, $data);

        if ($transacao->fatura_id !== $fatura->id) {
            $transacao->updateQuietly(['fatura_id' => $fatura->id]);
        }

        $this->recalcularValorTotal($fatura);
    }

    public function removerVinculoTransacao(Transacao $transacao): void
    {
        $faturaId = $transacao->getOriginal('fatura_id');

        $transacao->updateQuietly(['fatura_id' => null]);

        if ($faturaId) {
            $fatura = Fatura::find($faturaId);
            if ($fatura) {
                $this->recalcularValorTotal($fatura);
            }
        }
    }

    public function registrarPagamento(Fatura $fatura, float $valor, ?string $dataPagamento = null): Fatura
    {
        $fatura->update([
            'valor_pago' => $valor,
            'data_pagamento' => $dataPagamento ? Carbon::parse($dataPagamento) : now(),
            'status' => $this->determinarStatusAtualizado($fatura, $valor),
        ]);

        return $fatura->fresh();
    }

    private function determinarStatusAtualizado(Fatura $fatura, float $valorPago): string
    {
        return $valorPago >= (float) $fatura->valor_total
            ? StatusFatura::Paga->value
            : StatusFatura::Parcial->value;
    }

    public function listarAbertas(User $user): Collection
    {
        $cartaoIds = $user->cartoesCredito()->pluck('id');

        return Fatura::whereIn('cartao_id', $cartaoIds)
            ->whereIn('status', [StatusFatura::Aberta->value, StatusFatura::Parcial->value])
            ->orderBy('ano')
            ->orderBy('mes')
            ->get();
    }

    public function listarTodas(User $user): Collection
    {
        $cartaoIds = $user->cartoesCredito()->pluck('id');

        return Fatura::whereIn('cartao_id', $cartaoIds)
            ->orderBy('ano', 'desc')
            ->orderBy('mes', 'desc')
            ->get();
    }

    public function detalhes(Fatura $fatura): array
    {
        $transacoes = $fatura->transacoes()
            ->with(['categoria', 'user', 'membro', 'parcelas'])
            ->orderBy('data')
            ->get();

        return [
            'fatura' => $fatura->load('cartao.bandeira'),
            'transacoes' => $transacoes,
            'total' => (float) $fatura->valor_total,
            'pago' => (float) $fatura->valor_pago,
            'pendente' => $fatura->saldo_pendente,
        ];
    }

    /**
     * Returns the complex fatura-atual structure (for Dashboard & Alerta services).
     */
    public function obterFaturaAtual(User $user): array
    {
        $faturas = [];
        $totalGeral = 0;

        foreach ($user->cartoesCredito as $cartao) {
            $fatura = $this->obterFaturaAtualDoCartao($cartao);
            $valorPendente = $fatura ? $fatura->saldo_pendente : 0;

            $faturas[] = [
                'cartao_id' => $cartao->id,
                'cartao_nome' => $cartao->nome,
                'valor' => $valorPendente,
                'mes_referencia' => $fatura ? sprintf('%04d-%02d', $fatura->ano, $fatura->mes) : null,
                'dia_vencimento' => $cartao->dia_vencimento,
                'limite' => (float) $cartao->limite,
                'limite_disponivel' => (float) $cartao->limite - $valorPendente,
                'fatura_id' => $fatura?->id,
            ];

            $totalGeral += $valorPendente;
        }

        return [
            'faturas' => $faturas,
            'total_geral' => $totalGeral,
        ];
    }

    /**
     * Returns the saldo pendente total (float) for SaldoDisponivelService.
     */
    public function calcularFaturaAtual(User $user): float
    {
        $total = 0;
        foreach ($user->cartoesCredito as $cartao) {
            $fatura = $this->obterFaturaAtualDoCartao($cartao);
            if ($fatura && $fatura->saldo_pendente > 0) {
                $total += $fatura->saldo_pendente;
            }
        }

        return $total;
    }

    private function obterFaturaAtualDoCartao(CartaoCredito $cartao): ?Fatura
    {
        $fechamento = $cartao->dia_fechamento;
        $hoje = (int) now()->format('d');
        $mes = (int) now()->format('m');
        $ano = (int) now()->format('Y');

        if ($hoje > $fechamento) {
            $proximo = now()->copy()->addMonthNoOverflow();
            $mes = (int) $proximo->format('m');
            $ano = (int) $proximo->format('Y');
        }

        return $cartao->faturas()
            ->where('mes', $mes)
            ->where('ano', $ano)
            ->first();
    }

    /**
     * Complex structure for DashboardService / backward compat.
     */
    public function obterFaturaFutura(User $user, ?string $mesReferencia = null): array
    {
        $mes = $mesReferencia ?? now()->format('Y-m');
        $ano = (int) substr($mes, 0, 4);
        $mesInt = (int) substr($mes, 5, 2);

        $totalParcelas = 0;
        $detalhes = [];

        foreach ($user->cartoesCredito as $cartao) {
            foreach ($cartao->transacoes as $transacao) {
                $parcelasFuturas = $transacao->parcelas()
                    ->whereYear('data_vencimento', $ano)
                    ->whereMonth('data_vencimento', $mesInt)
                    ->get();

                foreach ($parcelasFuturas as $parcela) {
                    $totalParcelas += (float) $parcela->valor;
                    $detalhes[] = [
                        'transacao_descricao' => $transacao->descricao,
                        'parcela' => $parcela->numero_parcela.'/'.$parcela->total_parcelas,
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

    /**
     * Returns the float total of future installments for a month.
     */
    public function calcularFaturaFutura(User $user, string $mesReferencia): float
    {
        $ano = (int) substr($mesReferencia, 0, 4);
        $mes = (int) substr($mesReferencia, 5, 2);

        $total = 0;
        foreach ($user->cartoesCredito as $cartao) {
            foreach ($cartao->transacoes as $transacao) {
                foreach ($transacao->parcelas as $parcela) {
                    if ((int) $parcela->data_vencimento->format('Y') === $ano
                        && (int) $parcela->data_vencimento->format('m') === $mes) {
                        $total += (float) $parcela->valor;
                    }
                }
            }
        }

        return $total;
    }
}
