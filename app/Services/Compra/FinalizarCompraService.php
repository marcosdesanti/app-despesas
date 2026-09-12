<?php

namespace App\Services\Compra;

use App\Enums\FormaPagamento;
use App\Enums\StatusTransacao;
use App\Enums\TipoTransacao;
use App\Models\Compra;
use App\Models\NfcePreview;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class FinalizarCompraService
{
    private const MAPA_FORMA_PAGAMENTO = [
        'Cartão' => 'debito',
        'Dinheiro' => 'dinheiro',
        'Pix' => 'pix',
        'Crédito' => 'credito',
        'Débito' => 'debito',
    ];

    public function __construct(
        private CompraService $compraService,
    ) {}

    public function finalizar(User $user, string $token, array $dados): Compra
    {
        $preview = NfcePreview::where('token', $token)->firstOrFail();

        if ($preview->user_id !== $user->id) {
            throw new \RuntimeException('Preview não pertence a este usuário.');
        }

        if (!$preview->isCompleted()) {
            throw new \RuntimeException('Preview ainda não está pronto.');
        }

        if ($preview->chave_acesso) {
            $existente = Compra::where('chave_acesso_nfce', $preview->chave_acesso)->first();
            if ($existente) {
                throw new \RuntimeException('Esta NFC-e já foi importada.');
            }
        }

        $contaId = $dados['conta_id'] ?? null;
        $categoriaId = $dados['categoria_id'] ?? null;
        $numeroParcelas = max(1, (int) ($dados['numero_parcelas'] ?? 1));
        $dataCompra = $dados['data_compra'] ?? now()->toDateString();

        return DB::transaction(function () use ($user, $preview, $dados, $contaId, $categoriaId, $numeroParcelas, $dataCompra) {
            $estabelecimento = $this->compraService->buscarOuCriarEstabelecimento($preview->estabelecimento_json);

            $compra = Compra::create([
                'user_id' => $user->id,
                'estabelecimento_id' => $estabelecimento->id,
                'conta_id' => $contaId,
                'data_compra' => $dataCompra,
                'valor_total' => $preview->valor_total,
                'chave_acesso_nfce' => $preview->chave_acesso,
                'status' => 'confirmada',
            ]);

            $categorias = $dados['categorias_produtos'] ?? [];
            $eans = $dados['ean_produtos'] ?? [];

            foreach ($preview->itens_json as $item) {
                $item['ean'] = $eans[$item['nome']] ?? $item['ean'] ?? null;
                $categoriaProdutoId = $categorias[$item['nome']] ?? null;
                $produto = $this->compraService->buscarOuCriarProduto($user, $item, $categoriaProdutoId);

                $compra->itens()->create([
                    'produto_id' => $produto->id,
                    'quantidade' => $item['quantidade'],
                    'valor_unitario' => $item['valor_unitario'],
                    'valor_total' => $item['valor_total'],
                ]);

                $produto->update([
                    'ultimo_estabelecimento_id' => $estabelecimento->id,
                    'ultimo_preco' => $item['valor_unitario'],
                    'ultima_compra_data' => $dataCompra,
                ]);
            }

            $transacao = $this->criarTransacao($user, $compra, $preview, $contaId, $categoriaId, $dataCompra, $numeroParcelas);

            $compra->update(['transacao_id' => $transacao->id]);

            $estabelecimento->update(['ultima_compra_data' => $dataCompra]);

            $preview->update(['status' => 'used']);

            return $compra->load('itens', 'estabelecimento', 'transacao');
        });
    }

    private function criarTransacao(User $user, Compra $compra, NfcePreview $preview, ?int $contaId, ?int $categoriaId, string $dataCompra, int $numeroParcelas): \App\Models\Transacao
    {
        $formaPagamentoEnum = $this->mapearFormaPagamento($preview->forma_pagamento);

        $transacao = \App\Models\Transacao::create([
            'user_id' => $user->id,
            'conta_id' => $contaId,
            'tipo' => TipoTransacao::Despesa,
            'valor' => $preview->valor_total,
            'data' => $dataCompra,
            'categoria_id' => $categoriaId,
            'descricao' => 'Compra NFC-e: ' . ($preview->estabelecimento_json['nome'] ?? 'desconhecido'),
            'status' => StatusTransacao::Pendente,
            'forma_pagamento' => $formaPagamentoEnum,
        ]);

        $valorParcela = round($preview->valor_total / $numeroParcelas, 2);

        for ($i = 1; $i <= $numeroParcelas; $i++) {
            $vencimento = date('Y-m-d', strtotime($dataCompra . " +" . ($i - 1) . " month"));
            $valor = $i === $numeroParcelas
                ? round($preview->valor_total - ($valorParcela * ($numeroParcelas - 1)), 2)
                : $valorParcela;

            $transacao->parcelas()->create([
                'numero_parcela' => $i,
                'total_parcelas' => $numeroParcelas,
                'valor' => $valor,
                'data_vencimento' => $vencimento,
            ]);
        }

        return $transacao;
    }

    private function mapearFormaPagamento(?string $forma): ?FormaPagamento
    {
        if ($forma === null) return null;
        $chave = self::MAPA_FORMA_PAGAMENTO[$forma] ?? null;
        if ($chave === null) return null;
        return FormaPagamento::tryFrom($chave);
    }
}
