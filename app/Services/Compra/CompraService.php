<?php

namespace App\Services\Compra;

use App\Models\Estabelecimento;
use App\Models\Produto;
use App\Models\User;

class CompraService
{
    public function buscarOuCriarEstabelecimento(array $dados): Estabelecimento
    {
        if (!empty($dados['cnpj'])) {
            $estabelecimento = Estabelecimento::where('cnpj', $dados['cnpj'])->first();
            if ($estabelecimento) {
                return $estabelecimento;
            }
        }

        return Estabelecimento::create([
            'nome' => $dados['nome'] ?? 'Desconhecido',
            'nome_fiscal' => $dados['nome_fiscal'] ?? null,
            'cnpj' => $dados['cnpj'] ?? null,
            'endereco' => $dados['endereco'] ?? null,
        ]);
    }

    public function buscarOuCriarProduto(User $user, array $dadosItem, ?int $categoriaId = null): Produto
    {
        if (!empty($dadosItem['ean'])) {
            $produto = Produto::where('user_id', $user->id)
                ->where('ean', $dadosItem['ean'])
                ->first();

            if ($produto) {
                return $produto;
            }
        }

        return Produto::create([
            'user_id' => $user->id,
            'nome' => $dadosItem['nome'],
            'ean' => $dadosItem['ean'] ?? null,
            'categoria_produto_id' => $categoriaId,
        ]);
    }
}
