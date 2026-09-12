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

        $fetchMock = $this->createMock(NfceFetchService::class);
        $fetchMock->method('fetchUrl')->with($url)->willReturn($html);

        $extractor = new NfceExtractorService(
            app(NfceParserService::class),
            app(NfceHtmlParserService::class),
            $fetchMock,
        );

        $job = new FetchNfceXmlJob($user->id, $url, $token);
        $job->handle($extractor);

        $preview = NfcePreview::where('token', $token)->first();

        $this->assertNotNull($preview);
        $this->assertEquals($user->id, $preview->user_id);
        $this->assertEquals('completed', $preview->status, 'Error: ' . ($preview->error_message ?? 'none'));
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

        $fetchMock = $this->createMock(NfceFetchService::class);
        $fetchMock->method('fetchUrl')->with($url)->willThrowException(new \RuntimeException('Not Found'));

        $extractor = new NfceExtractorService(
            app(NfceParserService::class),
            app(NfceHtmlParserService::class),
            $fetchMock,
        );

        $job = new FetchNfceXmlJob($user->id, $url, $token);
        $job->handle($extractor);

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

        $fetchMock = $this->createMock(NfceFetchService::class);
        $fetchMock->method('fetchUrl')->with($url)->willReturn('<?xml version="1.0"?><invalid>data</invalid>');

        $extractor = new NfceExtractorService(
            app(NfceParserService::class),
            app(NfceHtmlParserService::class),
            $fetchMock,
        );

        $job = new FetchNfceXmlJob($user->id, $url, $token);
        $job->handle($extractor);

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

        $fetchMock = $this->createMock(NfceFetchService::class);
        $fetchMock->method('fetchUrl')->with($url)->willReturn($spHtml);
        $fetchMock->method('fetchCompletaSp')->willThrowException(new \RuntimeException('Simulated failure'));

        $extractor = new NfceExtractorService(
            app(NfceParserService::class),
            app(NfceHtmlParserService::class),
            $fetchMock,
        );

        $job = new FetchNfceXmlJob($user->id, $url, $token);
        $job->handle($extractor);

        $preview = NfcePreview::where('token', $token)->first();

        $this->assertNotNull($preview);
        $this->assertEquals('completed', $preview->status, 'Error: ' . ($preview->error_message ?? 'none'));
        $this->assertEquals('68232065000600', $preview->estabelecimento_json['cnpj']);
        $this->assertStringContainsString('Passa', $preview->estabelecimento_json['nome']);
        $this->assertCount(27, $preview->itens_json);
        $this->assertEquals(273.48, (float) $preview->valor_total);
        $this->assertEquals('Cartão', $preview->forma_pagamento);
    }

    public function test_job_parse_sp_html_completa_retorna_captcha_fallback_resumida(): void
    {
        $user = User::factory()->create();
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

        $captchaHtml = '<html><body><div id="divErroMaster"><span id="spnErroMaster"></span></div><div class="g-recaptcha"></div></body></html>';

        $fetchMock = $this->createMock(NfceFetchService::class);
        $fetchMock->method('fetchUrl')->willReturn($spHtml);
        $fetchMock->method('fetchCompletaSp')->willReturn($captchaHtml);

        $extractor = new NfceExtractorService(
            app(NfceParserService::class),
            app(NfceHtmlParserService::class),
            $fetchMock,
        );

        $job = new FetchNfceXmlJob($user->id, 'https://www.nfce.fazenda.sp.gov.br/teste', $token);
        $job->handle($extractor);

        $preview = NfcePreview::where('token', $token)->first();

        $this->assertNotNull($preview);
        $this->assertEquals('completed', $preview->status, 'Error: ' . ($preview->error_message ?? 'none'));
        $this->assertEquals('68232065000600', $preview->estabelecimento_json['cnpj']);
        $this->assertCount(27, $preview->itens_json);
        $this->assertEquals(273.48, (float) $preview->valor_total);
    }

    public function test_job_sp_merge_ean_da_pagina_completa_na_resumida(): void
    {
        $user = User::factory()->create();
        $token = (string) Str::uuid();

        NfcePreview::factory()->create([
            'user_id' => $user->id,
            'token' => $token,
            'status' => 'pending',
        ]);

        $spHtml = file_get_contents(base_path('tests/Fixtures/nfce-sp.html'));
        $completaHtml = file_get_contents(base_path('tests/Fixtures/nfce-sp-v400-completa.html'));
        if ($spHtml === false || $completaHtml === false) {
            $this->markTestSkipped('Fixtures SP v400 not found');
        }

        $fetchMock = $this->createMock(NfceFetchService::class);
        $fetchMock->method('fetchUrl')->willReturn($spHtml);
        $fetchMock->method('fetchCompletaSp')->willReturn($completaHtml);

        $extractor = new NfceExtractorService(
            app(NfceParserService::class),
            app(NfceHtmlParserService::class),
            $fetchMock,
        );

        $job = new FetchNfceXmlJob($user->id, 'https://www.nfce.fazenda.sp.gov.br/teste', $token);
        $job->handle($extractor);

        $preview = NfcePreview::where('token', $token)->first();

        $this->assertNotNull($preview);
        $this->assertEquals('completed', $preview->status, 'Error: ' . ($preview->error_message ?? 'none'));
        $this->assertCount(27, $preview->itens_json);
        $itens = $preview->itens_json;
        $this->assertEquals('7891527039351', $itens[0]['ean'] ?? null, 'EAN do primeiro item não mergeado');
        $this->assertEquals('7891164018764', $itens[1]['ean'] ?? null, 'EAN do segundo item não mergeado');
        $this->assertEquals('68232065000600', $preview->estabelecimento_json['cnpj'], 'Resumida deve permanecer como base');
        $this->assertEquals(273.48, (float) $preview->valor_total, 'Valor total da resumida preservado');
    }
}
