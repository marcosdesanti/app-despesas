<?php

namespace Tests\Feature\Produtos;

use App\Jobs\BuscarImagemProdutoJob;
use App\Models\Produto;
use App\Services\Produto\ProdutoImagemService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BuscarImagemProdutoJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_processa_produto_sem_imagem(): void
    {
        Http::fake([
            'world.openfoodfacts.org/*' => Http::response([
                'status' => 1,
                'product' => ['image_front_url' => 'https://images.openfoodfacts.org/job.jpg'],
            ], 200),
            'images.openfoodfacts.org/*' => Http::response('foto', 200, ['Content-Type' => 'image/jpeg']),
        ]);
        Storage::fake('public');

        $produto = Produto::factory()->create(['ean' => '7891000100101', 'imagem' => null]);

        (new BuscarImagemProdutoJob($produto->id))->handle(app(ProdutoImagemService::class));

        $this->assertSame('/storage/produtos/7891000100101.jpg', $produto->fresh()->imagem);
    }

    public function test_nao_refaz_quando_produto_ja_tem_imagem(): void
    {
        Http::fake(); // qualquer request falha
        Storage::fake('public');

        $produto = Produto::factory()->create(['ean' => '7891000100101', 'imagem' => '/storage/existente.jpg']);

        (new BuscarImagemProdutoJob($produto->id))->handle(app(ProdutoImagemService::class));

        $this->assertSame('/storage/existente.jpg', $produto->fresh()->imagem);
    }

    public function test_ignora_produto_inexistente(): void
    {
        $this->expectNotToPerformAssertions();

        (new BuscarImagemProdutoJob(999999))->handle(app(ProdutoImagemService::class));
    }
}