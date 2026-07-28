<?php

namespace Tests\Feature;

use App\Enums\TipoAlerta;
use App\Models\Alerta;
use App\Models\Conta;
use App\Models\LimiteMensal;
use App\Models\Transacao;
use App\Models\User;
use App\Services\AlertaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlertaServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_alerta_saldo_negativo(): void
    {
        $user = User::factory()->create();
        $conta = Conta::factory()->create(['saldo_atual' => -100]);
        $conta->users()->attach($user);

        $service = app(AlertaService::class);
        $alertas = $service->verificar($user);

        $this->assertCount(1, $alertas);
        $this->assertEquals(TipoAlerta::SaldoNegativo->value, $alertas[0]['tipo']);
    }

    public function test_sem_alertas_quando_tudo_ok(): void
    {
        $user = User::factory()->create();
        $conta = Conta::factory()->create(['saldo_atual' => 5000]);
        $conta->users()->attach($user);

        $service = app(AlertaService::class);
        $alertas = $service->verificar($user);

        $this->assertCount(0, $alertas);
    }

    public function test_alerta_limite_proximo(): void
    {
        $user = User::factory()->create();
        $conta = Conta::factory()->create(['saldo_atual' => 5000]);
        $conta->users()->attach($user);

        Alerta::factory()->create([
            'user_id' => $user->id,
            'tipo' => TipoAlerta::LimiteProximo,
            'ativo' => true,
            'config' => ['porcentagem' => 50],
        ]);

        LimiteMensal::factory()->create([
            'user_id' => $user->id,
            'mes_referencia' => now()->format('Y-m'),
            'valor_global' => 1000,
        ]);

        Transacao::factory()->count(3)->create([
            'user_id' => $user->id,
            'tipo' => 'despesa',
            'valor' => 200,
            'data' => now(),
        ]);

        $service = app(AlertaService::class);
        $alertas = $service->verificar($user);

        $this->assertNotEmpty($alertas);
    }
}
