<?php

namespace Tests\Feature\Nfce;

use App\Models\Compra;
use App\Models\Estabelecimento;
use App\Models\NfcePreview;
use App\Models\Produto;
use App\Models\CategoriaProduto;
use App\Models\User;
use App\Services\Nfce\ConfirmarCompraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ConfirmarCompraServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_confirma_compra_sem_transacao(): void
    {
        $user = User::factory()->create();
        $preview = NfcePreview::factory()->create([
            'user_id' => $user->id,
            'status' => 'completed',
        ]);

        $service = app(ConfirmarCompraService::class);
        $compra = $service->confirmar($user, $preview->token, [
            'vincular_despesa' => false,
        ]);

        $this->assertInstanceOf(Compra::class, $compra);
        $this->assertEquals($user->id, $compra->user_id);
        $this->assertNull($compra->transacao_id);
        $this->assertEquals('used', $preview->fresh()->status);
    }

    public function test_confirma_compra_cria_estabelecimento_se_nao_existe(): void
    {
        $user = User::factory()->create();
        $preview = NfcePreview::factory()->create([
            'user_id' => $user->id,
            'status' => 'completed',
            'estabelecimento_json' => [
                'cnpj' => '11222333000181',
                'nome' => 'SUPERMERCADO BOM PRECO',
                'nome_fiscal' => 'SUPERMERCADO BOM PRECO LTDA',
                'endereco' => 'RUA DAS FLORES, 150, CENTRO, SAO PAULO, SP',
            ],
        ]);

        $service = app(ConfirmarCompraService::class);
        $service->confirmar($user, $preview->token, [
            'vincular_despesa' => false,
        ]);

        $estabelecimento = Estabelecimento::where('cnpj', '11222333000181')->first();

        $this->assertNotNull($estabelecimento);
        $this->assertEquals('SUPERMERCADO BOM PRECO', $estabelecimento->nome);
    }

    public function test_confirma_compra_reusa_estabelecimento_existente(): void
    {
        $user = User::factory()->create();
        $estabelecimento = Estabelecimento::factory()->create([
            'cnpj' => '11222333000181',
            'nome' => 'MEU SUPERMERCADO',
        ]);

        $preview = NfcePreview::factory()->create([
            'user_id' => $user->id,
            'status' => 'completed',
            'estabelecimento_json' => [
                'cnpj' => '11222333000181',
                'nome' => 'SUPERMERCADO BOM PRECO',
            ],
        ]);

        $service = app(ConfirmarCompraService::class);
        $service->confirmar($user, $preview->token, [
            'vincular_despesa' => false,
        ]);

        $this->assertEquals(1, Estabelecimento::count());
        $compra = Compra::first();
        $this->assertEquals($estabelecimento->id, $compra->estabelecimento_id);
    }

    public function test_confirma_compra_cria_produtos_dedup_por_ean(): void
    {
        $user = User::factory()->create();

        Produto::factory()->create([
            'user_id' => $user->id,
            'ean' => '7891000100101',
            'nome' => 'ARROZ TIO JOAO 5KG',
        ]);

        $preview = NfcePreview::factory()->create([
            'user_id' => $user->id,
            'status' => 'completed',
            'estabelecimento_json' => [
                'cnpj' => '11222333000181',
                'nome' => 'MERCADO TESTE',
            ],
            'itens_json' => [
                [
                    'ean' => '7891000100101',
                    'nome' => 'ARROZ TIO JOAO 5KG',
                    'quantidade' => 2,
                    'valor_unitario' => 25.90,
                    'valor_total' => 51.80,
                ],
            ],
            'valor_total' => 51.80,
        ]);

        $service = app(ConfirmarCompraService::class);
        $service->confirmar($user, $preview->token, [
            'vincular_despesa' => false,
        ]);

        $this->assertEquals(1, Produto::count());
        $compra = Compra::first();
        $item = $compra->itens->first();
        $this->assertEquals(2.0, (float) $item->quantidade);
    }

    public function test_confirma_compra_aplica_categoria(): void
    {
        $user = User::factory()->create();
        $categoria = CategoriaProduto::factory()->create([
            'user_id' => $user->id,
            'nome' => 'ALIMENTACAO',
        ]);

        $preview = NfcePreview::factory()->create([
            'user_id' => $user->id,
            'status' => 'completed',
            'estabelecimento_json' => [
                'cnpj' => '11222333000181',
                'nome' => 'MERCADO TESTE',
            ],
            'itens_json' => [
                [
                    'ean' => null,
                    'nome' => 'ARROZ TIO JOAO 5KG',
                    'quantidade' => 1,
                    'valor_unitario' => 25.90,
                    'valor_total' => 25.90,
                ],
            ],
            'valor_total' => 25.90,
        ]);

        $service = app(ConfirmarCompraService::class);
        $compra = $service->confirmar($user, $preview->token, [
            'vincular_despesa' => false,
            'categorias_produtos' => [
                'ARROZ TIO JOAO 5KG' => $categoria->id,
            ],
        ]);

        $produto = Produto::first();
        $this->assertEquals($categoria->id, $produto->categoria_produto_id);
    }

    public function test_preview_expirado_retorna_erro(): void
    {
        $user = User::factory()->create();
        $preview = NfcePreview::factory()->expired()->create([
            'user_id' => $user->id,
        ]);

        $service = app(ConfirmarCompraService::class);

        $this->expectException(\RuntimeException::class);
        $service->confirmar($user, $preview->token, [
            'vincular_despesa' => false,
        ]);
    }

    public function test_preview_outro_usuario_retorna_erro(): void
    {
        $user = User::factory()->create();
        $outro = User::factory()->create();
        $preview = NfcePreview::factory()->create([
            'user_id' => $outro->id,
            'status' => 'completed',
        ]);

        $service = app(ConfirmarCompraService::class);

        $this->expectException(\RuntimeException::class);
        $service->confirmar($user, $preview->token, [
            'vincular_despesa' => false,
        ]);
    }
}
