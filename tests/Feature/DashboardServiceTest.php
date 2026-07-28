<?php

namespace Tests\Feature;

use App\Models\Conta;
use App\Models\LimiteMensal;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_obter_dados_retorna_dashboard_completo(): void
    {
        $user = User::factory()->create();
        $conta = Conta::factory()->create(['saldo_atual' => 5000]);
        $conta->users()->attach($user);

        $service = app(DashboardService::class);
        $dashboard = $service->obterDados($user);

        $dados = $dashboard->toArray();

        $this->assertArrayHasKey('saldo_disponivel', $dados);
        $this->assertArrayHasKey('limite_pessoal', $dados);
        $this->assertArrayHasKey('faturas', $dados);
        $this->assertArrayHasKey('gastos_por_categoria', $dados);
        $this->assertArrayHasKey('projecao', $dados);
        $this->assertArrayHasKey('alertas', $dados);
        $this->assertArrayHasKey('disponivel_final', $dados);
    }

    public function test_disponivel_final_considera_menor_valor(): void
    {
        $user = User::factory()->create();
        $conta = Conta::factory()->create(['saldo_atual' => 5000]);
        $conta->users()->attach($user);

        LimiteMensal::factory()->create([
            'user_id' => $user->id,
            'mes_referencia' => now()->format('Y-m'),
            'valor_global' => 1000,
        ]);

        $service = app(DashboardService::class);
        $dashboard = $service->obterDados($user);

        $this->assertEquals('1000.00', $dashboard->disponivelFinal);
    }
}
