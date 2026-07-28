<?php

namespace Tests\Feature;

use App\Models\Conta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransacaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_criar_transacao_despesa(): void
    {
        $user = User::factory()->create();
        $conta = Conta::factory()->create();
        $conta->users()->attach($user);

        $response = $this->actingAs($user)->postJson('/api/transacoes', [
            'conta_id' => $conta->id,
            'tipo' => 'despesa',
            'valor' => 250.00,
            'descricao' => 'Restaurante',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('descricao', 'Restaurante');
    }

    public function test_simular_transacao(): void
    {
        $user = User::factory()->create();
        $conta = Conta::factory()->create(['saldo_atual' => 5000]);
        $conta->users()->attach($user);

        $response = $this->actingAs($user)->postJson('/api/transacoes/simular', [
            'tipo' => 'despesa',
            'valor' => 300.00,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['saldo_disponivel_simulado', 'disponivel_final_simulado']);
    }

    public function test_dashboard_retorna_dados(): void
    {
        $user = User::factory()->create();
        $conta = Conta::factory()->create(['saldo_atual' => 5000]);
        $conta->users()->attach($user);

        $response = $this->actingAs($user)->getJson('/api/dashboard');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'saldo_disponivel', 'limite_pessoal', 'faturas',
                'gastos_por_categoria', 'projecao', 'alertas', 'disponivel_final',
            ]);
    }

    public function test_nao_autenticado_recebe_401(): void
    {
        $response = $this->getJson('/api/dashboard');
        $response->assertStatus(401);
    }
}
