<?php

namespace Tests\Feature;

use App\Enums\TipoTransacao;
use App\Models\CartaoCredito;
use App\Models\Parcela;
use App\Models\Transacao;
use App\Models\User;
use App\Services\FaturaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaturaServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_fatura_atual_sem_compras(): void
    {
        $user = User::factory()->create();
        $cartao = CartaoCredito::factory()->create(['nome' => 'Nubank']);
        $cartao->users()->attach($user);

        $service = app(FaturaService::class);
        $result = $service->obterFaturaAtual($user);

        $this->assertEquals(0, $result['total_geral']);
        $this->assertCount(1, $result['faturas']);
    }

    public function test_fatura_atual_com_compras(): void
    {
        $user = User::factory()->create();
        $cartao = CartaoCredito::factory()->create();
        $cartao->users()->attach($user);

        Transacao::factory()->count(3)->create([
            'user_id' => $user->id,
            'cartao_id' => $cartao->id,
            'tipo' => TipoTransacao::Despesa,
            'valor' => 100,
            'data' => now(),
        ]);

        $service = app(FaturaService::class);
        $result = $service->obterFaturaAtual($user);

        $this->assertEquals(300, $result['total_geral']);
    }

    public function test_fatura_futura_com_parcelas(): void
    {
        $user = User::factory()->create();
        $cartao = CartaoCredito::factory()->create();
        $cartao->users()->attach($user);

        $transacao = Transacao::factory()->create([
            'user_id' => $user->id,
            'cartao_id' => $cartao->id,
            'tipo' => TipoTransacao::Despesa,
            'valor' => 600,
            'descricao' => 'Curso online',
        ]);

        for ($i = 1; $i <= 6; $i++) {
            Parcela::factory()->create([
                'transacao_id' => $transacao->id,
                'numero_parcela' => $i,
                'total_parcelas' => 6,
                'valor' => 100,
                'data_vencimento' => now()->addMonths($i),
            ]);
        }

        $mesRef = now()->addMonth()->format('Y-m');

        $service = app(FaturaService::class);
        $result = $service->obterFaturaFutura($user, $mesRef);

        $this->assertEquals(100, $result['total_parcelas_futuras']);
    }
}
