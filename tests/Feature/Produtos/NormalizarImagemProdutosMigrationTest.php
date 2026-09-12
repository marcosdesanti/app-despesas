<?php

namespace Tests\Feature\Produtos;

use App\Models\Produto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NormalizarImagemProdutosMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_normaliza_urls_absolutas_locais_e_mantem_externas(): void
    {
        $local = Produto::factory()->create(['imagem' => 'http://localhost/storage/produtos/1.jpg']);
        $localOutroHost = Produto::factory()->create(['imagem' => 'http://192.168.0.10:8000/storage/produtos/2.jpg']);
        $externa = Produto::factory()->create(['imagem' => 'https://cdn.externo.com.br/foto.jpg']);
        $jaRelativa = Produto::factory()->create(['imagem' => '/storage/produtos/3.jpg']);

        require_once database_path('migrations/2026_09_13_000000_normalizar_imagem_produtos_para_url_relativa.php');
        (new \NormalizarImagemProdutosParaUrlRelativa())->up();

        $this->assertSame('/storage/produtos/1.jpg', $local->fresh()->imagem);
        $this->assertSame('/storage/produtos/2.jpg', $localOutroHost->fresh()->imagem);
        $this->assertSame('https://cdn.externo.com.br/foto.jpg', $externa->fresh()->imagem);
        $this->assertSame('/storage/produtos/3.jpg', $jaRelativa->fresh()->imagem);
    }
}