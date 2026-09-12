<?php

namespace App\Jobs;

use App\Models\Produto;
use App\Services\Produto\ProdutoImagemService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class BuscarImagemProdutoJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    public function __construct(
        public int $produtoId,
    ) {}

    public function handle(ProdutoImagemService $service): void
    {
        $produto = Produto::find($this->produtoId);

        if ($produto === null || blank($produto->ean) || filled($produto->imagem)) {
            return;
        }

        $service->buscarPeloEan($produto);
    }
}