<?php

namespace Tests\Feature;

use App\Enums\TipoTransacao;
use App\Models\LimiteMensal;
use App\Models\Transacao;
use App\Models\User;
use App\Services\LimitePessoalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LimitePessoalServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_sem_limite_definido_retorna_null(): void
    {
        $user = User::factory()->create();

        $service = app(LimitePessoalService::class);
        $dto = $service->calcular($user);

        $this->assertNull($dto->limiteGlobal);
    }

    public function test_com_limite_sem_gastos(): void
    {
        $user = User::factory()->create();
        LimiteMensal::factory()->create([
            'user_id' => $user->id,
            'mes_referencia' => now()->format('Y-m'),
            'valor_global' => 3000,
        ]);

        $service = app(LimitePessoalService::class);
        $dto = $service->calcular($user);

        $this->assertEquals('3000.00', $dto->limiteGlobal);
        $this->assertEquals('3000.00', $dto->saldoRestante);
    }

    public function test_com_gastos_dentro_do_limite(): void
    {
        $user = User::factory()->create();
        LimiteMensal::factory()->create([
            'user_id' => $user->id,
            'mes_referencia' => now()->format('Y-m'),
            'valor_global' => 3000,
        ]);

        Transacao::factory()->create([
            'user_id' => $user->id,
            'tipo' => TipoTransacao::Despesa,
            'valor' => 1200,
            'data' => now(),
        ]);

        $service = app(LimitePessoalService::class);
        $dto = $service->calcular($user);

        $this->assertEquals('1200.00', $dto->totalGastoNoMes);
        $this->assertEquals('1800.00', $dto->saldoRestante);
    }

    public function test_gastos_ultrapassam_limite(): void
    {
        $user = User::factory()->create();
        LimiteMensal::factory()->create([
            'user_id' => $user->id,
            'mes_referencia' => now()->format('Y-m'),
            'valor_global' => 1000,
        ]);

        Transacao::factory()->create([
            'user_id' => $user->id,
            'tipo' => TipoTransacao::Despesa,
            'valor' => 1500,
            'data' => now(),
        ]);

        $service = app(LimitePessoalService::class);
        $dto = $service->calcular($user);

        $this->assertEquals('1500.00', $dto->totalGastoNoMes);
        $this->assertEquals('0.00', $dto->saldoRestante);
    }
}
