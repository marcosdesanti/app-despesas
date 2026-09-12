<?php

namespace Tests\Feature\Produtos;

use App\Models\Produto;
use App\Services\Produto\ProdutoImagemService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProdutoImagemServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolver_baixa_imagem_e_retorna_url_local(): void
    {
        Http::fake([
            'world.openfoodfacts.org/*' => Http::response([
                'status' => 1,
                'product' => ['image_front_url' => 'https://images.openfoodfacts.org/front.jpg'],
            ], 200),
            'images.openfoodfacts.org/*' => Http::response(
                'foto-falsa-bytes',
                200,
                ['Content-Type' => 'image/jpeg']
            ),
        ]);
        Storage::fake('public');

        $url = app(ProdutoImagemService::class)->resolverImagemPeloEan('7891000100101');

        $this->assertSame('/storage/produtos/7891000100101.jpg', $url);
        $this->assertTrue(Storage::disk('public')->exists('produtos/7891000100101.jpg'));
    }

    public function test_resolver_retorna_null_quando_ean_nao_existe_no_off(): void
    {
        Http::fake([
            'world.openfoodfacts.org/*' => Http::response([
                'status' => 0,
                'status_verbose' => 'product not found',
            ], 200),
        ]);
        Storage::fake('public');

        $this->assertNull(app(ProdutoImagemService::class)->resolverImagemPeloEan('7891000100101'));
    }

    public function test_resolver_nao_aceita_download_que_nao_e_imagem(): void
    {
        Http::fake([
            'world.openfoodfacts.org/*' => Http::response([
                'status' => 1,
                'product' => ['image_front_url' => 'https://x.invalido/nao-imagem'],
            ], 200),
            'x.invalido/*' => Http::response('<html>erro</html>', 200, ['Content-Type' => 'text/html']),
        ]);
        Storage::fake('public');

        $this->assertNull(app(ProdutoImagemService::class)->resolverImagemPeloEan('7891000100101'));
        $this->assertCount(0, Storage::disk('public')->files('produtos'));
    }

    public function test_buscar_pelo_ean_grava_imagem_no_produto(): void
    {
        Http::fake([
            'world.openfoodfacts.org/*' => Http::response([
                'status' => 1,
                'product' => ['image_front_url' => 'https://images.openfoodfacts.org/front.jpg'],
            ], 200),
            'images.openfoodfacts.org/*' => Http::response('foto', 200, ['Content-Type' => 'image/jpeg']),
        ]);
        Storage::fake('public');

        $produto = Produto::factory()->create(['ean' => '7891000100101', 'imagem' => null]);

        app(ProdutoImagemService::class)->buscarPeloEan($produto);

        $this->assertSame('/storage/produtos/7891000100101.jpg', $produto->fresh()->imagem);
    }

    public function test_buscar_pelo_ean_nao_refaz_quando_ja_tem_imagem(): void
    {
        Http::fake(); // qualquer request falha
        Storage::fake('public');

        $produto = Produto::factory()->create(['ean' => '7891000100101', 'imagem' => '/storage/ja-tem.jpg']);

        app(ProdutoImagemService::class)->buscarPeloEan($produto);

        $this->assertSame('/storage/ja-tem.jpg', $produto->fresh()->imagem);
    }

    public function test_url_para_armazenar_normaliza_local_absoluta_para_relativa(): void
    {
        $this->assertSame(
            '/storage/produtos/7891515496357.jpg',
            ProdutoImagemService::urlImagemParaArmazenar('http://localhost/storage/produtos/7891515496357.jpg'),
        );
        $this->assertSame(
            '/storage/produtos/outra.jpg',
            ProdutoImagemService::urlImagemParaArmazenar('http://192.168.0.10:8000/storage/produtos/outra.jpg'),
        );
        $this->assertSame(
            'https://cdn.externo.com.br/foto.jpg',
            ProdutoImagemService::urlImagemParaArmazenar('https://cdn.externo.com.br/foto.jpg'),
        );
        $this->assertNull(ProdutoImagemService::urlImagemParaArmazenar(null));
    }

    public function test_url_para_exibicao_resolve_local_para_absoluta_do_host(): void
    {
        $this->assertSame(
            'http://localhost/storage/produtos/7891515496357.jpg',
            ProdutoImagemService::urlParaExibicao('/storage/produtos/7891515496357.jpg'),
        );
        $this->assertSame(
            'https://cdn.externo.com.br/foto.jpg',
            ProdutoImagemService::urlParaExibicao('https://cdn.externo.com.br/foto.jpg'),
        );
        $this->assertNull(ProdutoImagemService::urlParaExibicao(null));
    }

    public function test_reconciliar_normaliza_url_local_absoluta_para_relativa(): void
    {
        Storage::fake('public');

        $data = ProdutoImagemService::reconciliarImagem([
            'nome' => 'PAO FRANCES KG',
            'imagem_arquivo' => null,
            'imagem_url' => 'http://localhost/storage/produtos/antiga.jpg',
        ]);

        $this->assertSame('/storage/produtos/antiga.jpg', $data['imagem']);
    }

    public function test_definir_por_url_grava_url_valida_e_rejeita_invalida(): void
    {
        Http::fake([
            'https://site-bom.com.br/*' => Http::response('foto', 200, ['Content-Type' => 'image/jpeg']),
            'https://site-404.com.br/*' => Http::response('', 404, ['Content-Type' => 'text/html']),
        ]);

        $service = app(ProdutoImagemService::class);
        $produto = Produto::factory()->create(['imagem' => null]);

        $this->assertTrue($service->definirPorUrl($produto, 'https://site-bom.com.br/foto.jpg'));
        $this->assertSame('https://site-bom.com.br/foto.jpg', $produto->fresh()->imagem);

        $this->assertFalse($service->definirPorUrl($produto, 'https://site-404.com.br/n.jpg'));
        $this->assertSame('https://site-bom.com.br/foto.jpg', $produto->fresh()->imagem);
    }
}