<?php

namespace Tests\Feature\Nfce;

use App\Models\Produto;
use App\Models\User;
use App\Services\Compra\CompraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompraServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_sem_ean_reutiliza_produto_existente_por_nome(): void
    {
        $user = User::factory()->create();
        Produto::factory()->create([
            'user_id' => $user->id,
            'nome' => 'ARROZ TIO JOAO 5KG',
            'ean' => null,
        ]);

        $service = app(CompraService::class);
        $produto = $service->buscarOuCriarProduto($user, [
            'nome' => 'ARROZ TIO JOAO 5KG',
            'ean' => null,
        ]);

        $this->assertEquals(1, Produto::where('user_id', $user->id)->count());
        $this->assertSame('ARROZ TIO JOAO 5KG', $produto->nome);
    }

    public function test_item_com_ean_atualiza_produto_existente_por_nome(): void
    {
        $user = User::factory()->create();
        Produto::factory()->create([
            'user_id' => $user->id,
            'nome' => 'ARROZ TIO JOAO 5KG',
            'ean' => null,
        ]);

        $service = app(CompraService::class);
        $produto = $service->buscarOuCriarProduto($user, [
            'nome' => 'ARROZ TIO JOAO 5KG',
            'ean' => '7891000100101',
        ]);

        $this->assertEquals(1, Produto::where('user_id', $user->id)->count());
        $this->assertEquals('7891000100101', $produto->fresh()->ean);
    }

    public function test_reutiliza_produto_existente_pelo_ean(): void
    {
        $user = User::factory()->create();
        Produto::factory()->create([
            'user_id' => $user->id,
            'nome' => 'ARROZ TIO JOAO 5KG',
            'ean' => '7891000100101',
        ]);

        $service = app(CompraService::class);
        $produto = $service->buscarOuCriarProduto($user, [
            'nome' => 'ARROZ TIO JOAO 5KG',
            'ean' => '7891000100101',
        ]);

        $this->assertEquals(1, Produto::where('user_id', $user->id)->count());
        $this->assertEquals('7891000100101', $produto->ean);
    }

    public function test_cria_produto_novo_quando_nao_existe(): void
    {
        $user = User::factory()->create();

        $service = app(CompraService::class);
        $produto = $service->buscarOuCriarProduto($user, [
            'nome' => 'PAO FRANCES KG',
            'ean' => null,
        ]);

        $this->assertEquals(1, Produto::where('user_id', $user->id)->count());
        $this->assertNull($produto->ean);
    }
}