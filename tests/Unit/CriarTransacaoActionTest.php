<?php

namespace Tests\Unit;

use App\Actions\Transacao\CriarTransacaoAction;
use App\Enums\TipoTransacao;
use App\Models\CartaoCredito;
use App\Models\Conta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CriarTransacaoActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_cria_transacao_simples(): void
    {
        $user = User::factory()->create();
        $conta = Conta::factory()->create();
        $conta->users()->attach($user);

        $action = app(CriarTransacaoAction::class);
        $transacao = $action->executar([
            'user_id' => $user->id,
            'conta_id' => $conta->id,
            'tipo' => TipoTransacao::Despesa->value,
            'valor' => 150.00,
            'descricao' => 'Supermercado',
            'categoria_id' => null,
        ]);

        $this->assertDatabaseHas('transacoes', [
            'id' => $transacao->id,
            'valor' => 150.00,
            'descricao' => 'Supermercado',
        ]);
    }

    public function test_cria_transacao_parcelada(): void
    {
        $user = User::factory()->create();
        $cartao = CartaoCredito::factory()->create();
        $cartao->users()->attach($user);

        $action = app(CriarTransacaoAction::class);
        $transacao = $action->executar([
            'user_id' => $user->id,
            'cartao_id' => $cartao->id,
            'tipo' => TipoTransacao::Despesa->value,
            'valor' => 600.00,
            'descricao' => 'Curso',
            'parcelas' => 6,
        ]);

        $this->assertCount(6, $transacao->parcelas);
    }
}
