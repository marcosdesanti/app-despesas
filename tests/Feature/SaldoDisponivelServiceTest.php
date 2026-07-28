<?php

namespace Tests\Feature;

use App\Enums\StatusTransacao;
use App\Enums\TipoTransacao;
use App\Models\CartaoCredito;
use App\Models\Conta;
use App\Models\Transacao;
use App\Models\User;
use App\Services\SaldoDisponivelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaldoDisponivelServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_calcula_saldo_sem_transacoes(): void
    {
        $user = User::factory()->create();
        $conta = Conta::factory()->create(['saldo_atual' => 5000]);
        $conta->users()->attach($user);

        $service = app(SaldoDisponivelService::class);
        $dto = $service->calcular($user);

        $this->assertEquals('5000.00', $dto->saldoDisponivelReal);
        $this->assertEquals('5000.00', $dto->saldoContas);
    }

    public function test_calcula_saldo_com_receitas_e_despesas(): void
    {
        $user = User::factory()->create();
        $conta = Conta::factory()->create(['saldo_atual' => 3000]);
        $conta->users()->attach($user);

        Transacao::factory()->create([
            'user_id' => $user->id,
            'tipo' => TipoTransacao::Receita,
            'valor' => 2000,
            'status' => StatusTransacao::Pendente,
            'data' => now(),
        ]);

        Transacao::factory()->create([
            'user_id' => $user->id,
            'tipo' => TipoTransacao::Despesa,
            'valor' => 500,
            'recorrente' => true,
            'data' => now(),
        ]);

        $service = app(SaldoDisponivelService::class);
        $dto = $service->calcular($user);

        $this->assertEquals('4500.00', $dto->saldoDisponivelReal);
    }

    public function test_saldo_disponivel_negativo(): void
    {
        $user = User::factory()->create();
        $conta = Conta::factory()->create(['saldo_atual' => 100]);
        $conta->users()->attach($user);

        $cartao = CartaoCredito::factory()->create([
            'dia_fechamento' => now()->addDays(5)->day,
        ]);
        $cartao->users()->attach($user);

        Transacao::factory()->create([
            'user_id' => $user->id,
            'cartao_id' => $cartao->id,
            'tipo' => TipoTransacao::Despesa,
            'valor' => 500,
            'data' => now(),
        ]);

        $service = app(SaldoDisponivelService::class);
        $dto = $service->calcular($user);

        $this->assertLessThan(0, (float) $dto->saldoDisponivelReal);
    }
}
