<?php

namespace Tests\Feature\Nfce;

use App\Jobs\FetchNfceXmlJob;
use App\Models\NfcePreview;
use App\Models\User;
use App\Services\Nfce\NfceExtractorService;
use App\Services\Nfce\NfceFetchService;
use App\Services\Nfce\NfceHtmlParserService;
use App\Services\Nfce\NfceParserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class NfceImportIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_fluxo_completo_importacao_nfce(): void
    {
        $user = User::factory()->create();
        $xml = file_get_contents(base_path('tests/Fixtures/nfce.xml'));

        $chave = '43200600012345678900550010000000011515100001';
        $url = 'https://www.sefaz.rs.gov.br/NFCE/NFCE-COM.aspx?p=' . $chave;

        // Step 1: Create preview and process job manually
        $token = (string) Str::uuid();

        NfcePreview::create([
            'user_id' => $user->id,
            'token' => $token,
            'chave_acesso' => $chave,
            'estabelecimento_json' => [],
            'itens_json' => [],
            'data_expiracao' => now()->addMinutes(30),
            'status' => 'pending',
        ]);

        $html = '<html><script>var xml = "' . base64_encode($xml) . '"</script></html>';

        $fetchMock = $this->createMock(NfceFetchService::class);
        $fetchMock->method('fetchUrl')->with($url)->willReturn($html);

        $extractor = new NfceExtractorService(
            app(NfceParserService::class),
            app(NfceHtmlParserService::class),
            $fetchMock,
        );

        $job = new FetchNfceXmlJob(
            $user->id,
            $url,
            $token,
        );
        $job->handle($extractor);

        // Step 2: Fetch preview
        $response = $this->actingAs($user)
            ->getJson("/api/compras/preview/{$token}");

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'completed',
        ]);

        // Step 4: Confirm compra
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

        // EANs extraídos do XML (cEAN) persistidos nos produtos
        $this->assertSame('7891000100101', \App\Models\Produto::where('nome', 'ARROZ TIO JOAO 5KG')->first()->ean);
        $this->assertSame('7892000200202', \App\Models\Produto::where('nome', 'FEIJAO CARIOCA TIPO 1KG')->first()->ean);
        $this->assertNull(\App\Models\Produto::where('nome', 'PAO FRANCES KG')->first()->ean);

        // Step 5: Preview marcado como usado
        $preview = NfcePreview::where('token', $token)->first();
        $this->assertEquals('used', $preview->status);
    }
}
