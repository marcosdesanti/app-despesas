<?php

namespace App\Services\Compra;

use App\Jobs\BuscarImagemProdutoJob;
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
                if (!empty($dados['telefone']) && empty($estabelecimento->telefone)) {
                    $estabelecimento->update(['telefone' => $dados['telefone']]);
                }
                return $estabelecimento;
            }
        }

        $nomeFantasia = !empty($dados['nome_fantasia'])
            ? $dados['nome_fantasia']
            : (!empty($dados['nome']) ? $dados['nome'] : 'Desconhecido');
        $nomeFiscal = $dados['nome_fiscal'] ?? $dados['nome'] ?? null;

        return Estabelecimento::create([
            'nome' => $nomeFantasia,
            'nome_fiscal' => $nomeFiscal,
            'cnpj' => $dados['cnpj'] ?? null,
            'endereco' => $dados['endereco'] ?? null,
            'telefone' => $dados['telefone'] ?? null,
        ]);
    }

    public function buscarOuCriarProduto(User $user, array $dadosItem, ?int $categoriaId = null): Produto
    {
        if (!empty($dadosItem['ean'])) {
            $produto = Produto::where('user_id', $user->id)
                ->where('ean', $dadosItem['ean'])
                ->first();

            if ($produto) {
                $this->dispararBuscaImagem($produto);

                return $produto;
            }
        }

        $produto = Produto::where('user_id', $user->id)
            ->where('nome', $dadosItem['nome'])
            ->first();

        if ($produto) {
            if (!empty($dadosItem['ean']) && $produto->ean === null) {
                $produto->update(['ean' => $dadosItem['ean']]);
            }

            if ($categoriaId !== null) {
                $produto->update(['categoria_produto_id' => $categoriaId]);
            }

            $this->dispararBuscaImagem($produto);

            return $produto;
        }

        $produto = Produto::create([
            'user_id' => $user->id,
            'nome' => $dadosItem['nome'],
            'ean' => $dadosItem['ean'] ?? null,
            'categoria_produto_id' => $categoriaId,
        ]);

        $this->dispararBuscaImagem($produto);

        return $produto;
    }

    private function dispararBuscaImagem(Produto $produto): void
    {
        if ($produto->ean !== null && $produto->imagem === null) {
            BuscarImagemProdutoJob::dispatch($produto->id);
        }
    }
}
