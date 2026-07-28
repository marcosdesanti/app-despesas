<?php

namespace Tests\Feature;

use App\Models\Conta;
use App\Models\User;
use App\Services\ProjecaoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjecaoServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_projecao_6_meses(): void
    {
        $user = User::factory()->create();
        $conta = Conta::factory()->create(['saldo_atual' => 5000]);
        $conta->users()->attach($user);

        $service = app(ProjecaoService::class);
        $result = $service->projetar($user, 6);

        $this->assertCount(6, $result);
        $this->assertEquals(now()->format('Y-m'), $result[0]['mes_referencia']);
    }

    public function test_projecao_mes_atual_possui_campos(): void
    {
        $user = User::factory()->create();
        $conta = Conta::factory()->create(['saldo_atual' => 3000]);
        $conta->users()->attach($user);

        $service = app(ProjecaoService::class);
        $result = $service->projetar($user, 1);

        $this->assertCount(1, $result);
        $this->assertArrayHasKey('saldo_projetado', $result[0]);
        $this->assertArrayHasKey('receitas', $result[0]);
    }
}
