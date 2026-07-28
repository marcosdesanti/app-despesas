<?php

namespace Tests\Feature\Nfce;

use App\Models\NfcePreview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NfceImportIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_fluxo_completo_importacao_nfce(): void
    {
        $user = User::factory()->create();
        $xml = file_get_contents(base_path('tests/Fixtures/nfce.xml'));

        Http::fake([
            'https://www.sefaz.rs.gov.br/*' => Http::response(
                '<html><script>var xml = "' . base64_encode($xml) . '"</script></html>',
                200
            ),
        ]);

        // Passo 1: Preview
        $response = $this->actingAs($user)
            ->postJson('/api/compras/preview-nfce', [
                'chave_acesso' => '35200600012345678900550010000000011515100001',
            ]);

        $response->assertStatus(202);
        $token = $response->json('token');

        // Processa o job manualmente
        $job = new \App\Jobs\FetchNfceXmlJob(
            $user->id,
            'https://www.sefaz.rs.gov.br/NFCE/NFCE-COM.aspx?p=35200600012345678900550010000000011515100001',
            $token,
        );
        $job->handle(app(\App\Services\Nfce\NfceExtractorService::class));

        // Passo 2: Buscar preview
        $response = $this->actingAs($user)
            ->getJson("/api/compras/preview/{$token}");

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'ready',
        ]);

        // Passo 3: Confirmar compra
        $response = $this->actingAs($user)
            ->postJson('/api/compras/confirmar', [
                'token' => $token,
                'vincular_despesa' => false,
            ]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'id', 'estabelecimento', 'itens', 'valor_total',
        ]);

        $this->assertEquals(83.30, (float) $response->json('valor_total'));
        $this->assertCount(3, $response->json('itens'));

        // Passo 4: Preview foi marcado como usado
        $preview = NfcePreview::where('token', $token)->first();
        $this->assertEquals('used', $preview->status);
    }
}
