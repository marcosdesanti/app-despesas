<?php

namespace Tests\Feature\Nfce;

use App\Models\Compra;
use App\Models\NfcePreview;
use App\Models\Produto;
use App\Models\User;
use App\Services\Compra\FinalizarCompraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class FinalizarCompraServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_ean_produtos_grava_ean_no_produto_existente_por_nome(): void
    {
        $user = User::factory()->create();
        Produto::factory()->create([
            'user_id' => $user->id,
            'nome' => 'ARROZ TIO JOAO 5KG',
            'ean' => null,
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

        $service = app(FinalizarCompraService::class);
        $service->finalizar($user, $preview->token, [
            'numero_parcelas' => 1,
            'ean_produtos' => [
                'ARROZ TIO JOAO 5KG' => '7891000100101',
            ],
        ]);

        $this->assertEquals(1, Produto::where('user_id', $user->id)->count());
        $this->assertEquals('7891000100101', Produto::first()->ean);
        $this->assertEquals(1, Compra::count());
    }

    public function test_ean_produtos_vazio_mantem_produto_sem_ean(): void
    {
        $user = User::factory()->create();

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

        $service = app(FinalizarCompraService::class);
        $service->finalizar($user, $preview->token, [
            'numero_parcelas' => 1,
        ]);

        $this->assertEquals(1, Produto::where('user_id', $user->id)->count());
        $this->assertNull(Produto::first()->ean);
    }

    public function test_ean_produtos_nao_duplica_produto_entre_importacoes(): void
    {
        $user = User::factory()->create();

        Produto::factory()->create([
            'user_id' => $user->id,
            'nome' => 'ARROZ TIO JOAO 5KG',
            'ean' => '7891000100101',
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
                    'quantidade' => 1,
                    'valor_unitario' => 25.90,
                    'valor_total' => 25.90,
                ],
            ],
            'valor_total' => 25.90,
        ]);

        $service = app(FinalizarCompraService::class);
        $service->finalizar($user, $preview->token, [
            'numero_parcelas' => 1,
        ]);

        $this->assertEquals(1, Produto::where('user_id', $user->id)->count());
    }
}