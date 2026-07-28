<?php

namespace Tests\Feature\Nfce;

use App\Jobs\FetchNfceXmlJob;
use App\Models\NfcePreview;
use App\Models\User;
use App\Services\Nfce\NfceExtractorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class FetchNfceXmlJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_baixa_html_com_xml_embedded_e_atualiza_preview_ready(): void
    {
        $user = User::factory()->create();
        $xml = file_get_contents(base_path('tests/Fixtures/nfce.xml'));
        $url = 'https://www.sefaz.rs.gov.br/NFCE/NFCE-COM.aspx?p=43200600012345678900550010000000011515100001';
        $token = (string) Str::uuid();

        NfcePreview::factory()->create([
            'user_id' => $user->id,
            'token' => $token,
            'status' => 'pending',
        ]);

        $html = '<html><body><script>var xml = "' . base64_encode($xml) . '";</script></body></html>';

        Http::fake([
            $url => Http::response($html, 200),
        ]);

        $job = new FetchNfceXmlJob($user->id, $url, $token);
        $job->handle(app(NfceExtractorService::class));

        $preview = NfcePreview::where('token', $token)->first();

        $this->assertNotNull($preview);
        $this->assertEquals($user->id, $preview->user_id);
        $this->assertEquals('ready', $preview->status);
        $this->assertEquals(83.30, (float) $preview->valor_total);
        $this->assertEquals('SUPERMERCADO BOM PRECO', $preview->estabelecimento_json['nome']);
        $this->assertCount(3, $preview->itens_json);
    }

    public function test_job_erro_ao_baixar_html_marca_preview_error(): void
    {
        $user = User::factory()->create();
        $url = 'https://www.sefaz.rs.gov.br/NFCE/NFCE-COM.aspx?p=43200600012345678900550010000000011515100001';
        $token = (string) Str::uuid();

        NfcePreview::factory()->create([
            'user_id' => $user->id,
            'token' => $token,
            'status' => 'pending',
        ]);

        Http::fake([
            $url => Http::response('Not Found', 404),
        ]);

        $job = new FetchNfceXmlJob($user->id, $url, $token);
        $job->handle(app(NfceExtractorService::class));

        $preview = NfcePreview::where('token', $token)->first();

        $this->assertNotNull($preview);
        $this->assertEquals('error', $preview->status);
        $this->assertNotNull($preview->error_message);
    }

    public function test_job_parse_xml_invalido_marca_preview_error(): void
    {
        $user = User::factory()->create();
        $url = 'https://www.sefaz.rs.gov.br/NFCE/NFCE-COM.aspx?p=43200600012345678900550010000000011515100001';
        $token = (string) Str::uuid();

        NfcePreview::factory()->create([
            'user_id' => $user->id,
            'token' => $token,
            'status' => 'pending',
        ]);

        Http::fake([
            $url => Http::response('<?xml version="1.0"?><invalid>data</invalid>', 200),
        ]);

        $job = new FetchNfceXmlJob($user->id, $url, $token);
        $job->handle(app(NfceExtractorService::class));

        $preview = NfcePreview::where('token', $token)->first();

        $this->assertNotNull($preview);
        $this->assertEquals('error', $preview->status);
    }

    public function test_job_parse_sp_html_atualiza_preview_ready(): void
    {
        $user = User::factory()->create();
        $url = 'https://www.nfce.fazenda.sp.gov.br/NFCeConsultaPublica/Paginas/ConsultaQRCode.aspx?p=35260768232065000600653050000333571000654310|2|1|1|3c6b2d479cd758e2c43a3ebd7729416b293f5060';
        $token = (string) Str::uuid();

        NfcePreview::factory()->create([
            'user_id' => $user->id,
            'token' => $token,
            'status' => 'pending',
        ]);

        $spHtml = file_get_contents(base_path('tests/Fixtures/nfce-sp.html'));
        if ($spHtml === false) {
            $this->markTestSkipped('Fixture nfce-sp.html not found');
        }

        Http::fake([
            $url => Http::response($spHtml, 200),
        ]);

        $job = new FetchNfceXmlJob($user->id, $url, $token);
        $job->handle(app(NfceExtractorService::class));

        $preview = NfcePreview::where('token', $token)->first();

        $this->assertNotNull($preview);
        $this->assertEquals('ready', $preview->status);
        $this->assertEquals('68232065000600', $preview->estabelecimento_json['cnpj']);
        $this->assertStringContainsString('Passa', $preview->estabelecimento_json['nome']);
        $this->assertCount(27, $preview->itens_json);
    }
}
