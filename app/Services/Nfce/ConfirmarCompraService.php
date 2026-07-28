<?php

namespace App\Services\Nfce;

use App\Models\Compra;
use App\Models\NfcePreview;
use App\Models\User;
use App\Services\Compra\CompraService;
use Illuminate\Support\Facades\DB;

class ConfirmarCompraService
{
    public function __construct(
        private CompraService $compraService,
    ) {}

    public function confirmar(User $user, string $token, array $dados): Compra
    {
        $preview = NfcePreview::where('token', $token)->first();

        if (!$preview) {
            throw new \RuntimeException('Preview não encontrado.');
        }

        if ($preview->user_id !== $user->id) {
            throw new \RuntimeException('Preview não pertence a este usuário.');
        }

        if ($preview->isExpired()) {
            $preview->update(['status' => 'expired']);
            throw new \RuntimeException('Preview expirado. Faça uma nova importação.');
        }

        if (!$preview->isReady()) {
            throw new \RuntimeException('Preview ainda não está pronto.');
        }

        return DB::transaction(function () use ($user, $preview, $dados) {
            $estabelecimento = $this->compraService->buscarOuCriarEstabelecimento($preview->estabelecimento_json);

            $compra = Compra::create([
                'user_id' => $user->id,
                'estabelecimento_id' => $estabelecimento->id,
                'transacao_id' => null,
                'data_compra' => now(),
                'valor_total' => $preview->valor_total,
                'desconto' => 0,
                'chave_acesso_nfce' => $preview->chave_acesso,
            ]);

            $categorias = $dados['categorias_produtos'] ?? [];

            foreach ($preview->itens_json as $item) {
                $categoriaId = $categorias[$item['nome']] ?? null;
                $produto = $this->compraService->buscarOuCriarProduto($user, $item, $categoriaId);

                $compra->itens()->create([
                    'produto_id' => $produto->id,
                    'quantidade' => $item['quantidade'],
                    'valor_unitario' => $item['valor_unitario'],
                    'valor_total' => $item['valor_total'],
                ]);
            }

            $preview->update(['status' => 'used']);

            return $compra->load('itens', 'estabelecimento');
        });
    }
}
