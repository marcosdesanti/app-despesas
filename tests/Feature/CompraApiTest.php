<?php

namespace Tests\Feature;

use App\Models\NfcePreview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompraApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_preview_nfce_dispara_job(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/compras/preview-nfce', [
                'chave_acesso' => '35200600012345678900550010000000011515100001',
            ]);

        $response->assertStatus(202);
        $response->assertJsonStructure(['token']);
    }

    public function test_preview_nfce_valida_chave(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/compras/preview-nfce', [
                'chave_acesso' => 'invalida',
            ]);

        $response->assertStatus(422);
    }

    public function test_buscar_preview_retorna_dados(): void
    {
        $preview = NfcePreview::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'completed',
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/compras/preview/{$preview->token}");

        $response->assertStatus(200);
        $response->assertJson([
            'token' => $preview->token,
            'status' => 'completed',
        ]);
    }

    public function test_buscar_preview_outro_usuario_retorna_404(): void
    {
        $outro = User::factory()->create();
        $preview = NfcePreview::factory()->create([
            'user_id' => $outro->id,
            'status' => 'completed',
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/compras/preview/{$preview->token}");

        $response->assertStatus(404);
    }

    public function test_confirmar_compra(): void
    {
        $preview = NfcePreview::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'completed',
        ]);

        $response = $this->actingAs($this->user)
            ->postJson('/api/compras/confirmar', [
                'token' => $preview->token,
                'vincular_despesa' => false,
            ]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'id', 'estabelecimento', 'itens', 'valor_total',
        ]);
    }

    public function test_listar_compras(): void
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/compras');

        $response->assertStatus(200);
    }
}
