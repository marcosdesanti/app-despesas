<?php

namespace Tests\Feature\Nfce;

use App\Jobs\FetchNfceXmlJob;
use App\Models\NfcePreview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class FetchNfceXmlJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_baixa_xml_e_atualiza_preview_ready(): void
    {
        $user = User::factory()->create();
        $xml = file_get_contents(base_path('tests/Fixtures/nfce.xml'));
        $chave = '35200600012345678900550010000000011515100001';
        $token = (string) Str::uuid();

        NfcePreview::factory()->create([
            'user_id' => $user->id,
            'token' => $token,
            'status' => 'pending',
        ]);

        $html = '<html><body><script>var xml = "' . base64_encode($xml) . '";</script></body></html>';

        Http::fake([
            '*' => Http::response($html, 200),
        ]);

        $job = new FetchNfceXmlJob($user->id, $chave, $token);
        $job->handle(app(\App\Services\Nfce\NfceParserService::class));

        $preview = NfcePreview::where('token', $token)->first();

        $this->assertNotNull($preview);
        $this->assertEquals($user->id, $preview->user_id);
        $this->assertEquals('ready', $preview->status);
        $this->assertEquals(83.30, (float) $preview->valor_total);
        $this->assertEquals('SUPERMERCADO BOM PRECO', $preview->estabelecimento_json['nome']);
        $this->assertCount(3, $preview->itens_json);
    }

    public function test_job_erro_ao_baixar_xml_marca_preview_error(): void
    {
        $user = User::factory()->create();
        $chave = '35200600012345678900550010000000011515100001';
        $token = (string) Str::uuid();

        NfcePreview::factory()->create([
            'user_id' => $user->id,
            'token' => $token,
            'status' => 'pending',
        ]);

        Http::fake([
            '*' => Http::response('Not Found', 404),
        ]);

        $job = new FetchNfceXmlJob($user->id, $chave, $token);
        $job->handle(app(\App\Services\Nfce\NfceParserService::class));

        $preview = NfcePreview::where('token', $token)->first();

        $this->assertNotNull($preview);
        $this->assertEquals('error', $preview->status);
        $this->assertNotNull($preview->error_message);
    }

    public function test_job_parse_xml_invalido_marca_preview_error(): void
    {
        $user = User::factory()->create();
        $chave = '35200600012345678900550010000000011515100001';
        $token = (string) Str::uuid();

        NfcePreview::factory()->create([
            'user_id' => $user->id,
            'token' => $token,
            'status' => 'pending',
        ]);

        Http::fake([
            '*' => Http::response('<?xml version="1.0"?><invalid>data</invalid>', 200),
        ]);

        $job = new FetchNfceXmlJob($user->id, $chave, $token);
        $job->handle(app(\App\Services\Nfce\NfceParserService::class));

        $preview = NfcePreview::where('token', $token)->first();

        $this->assertNotNull($preview);
        $this->assertEquals('error', $preview->status);
    }
}
