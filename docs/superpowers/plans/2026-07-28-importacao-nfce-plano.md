# Importação NFC-e — Plano de Implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Implementar importação de compras via QR Code NFC-e com preview, parsing de XML, deduplicação de produtos/estabelecimentos, categorização automática e vínculo opcional com despesas.

**Architecture:** Fluxo em 2 passos (preview assíncrono + confirmação). Job em fila baixa XML da SEFAZ. Service orquestra criação transacional de Compra + Itens + Produtos + Transação.

**Tech Stack:** Laravel 13+, FilamentPHP 5.7+, PostgreSQL, Laravel Sanctum, SimpleXMLElement (PHP nativo)

## Global Constraints

- Migrations, Models e Factories existentes de compras, produtos, estabelecimentos, categorias_produto, regras_categorizacao — NÃO recriar, apenas adicionar novos
- Seguir padrão pivot (conta_user, cartao_user) já estabelecido no código
- Nomes de produtos em UPPERCASE como vêm da NFC-e
- Preview expira em 30 minutos
- Tudo dentro de transação do banco na confirmação
- Testes com RefreshDatabase e HTTP fake

---

### Task 1: Migration + Model + Factory para nfce_previews

**Files:**
- Create: `database/migrations/2026_07_28_150309_create_nfce_previews_table.php`
- Create: `app/Models/NfcePreview.php`
- Create: `database/factories/NfcePreviewFactory.php`

**Interfaces:**
- Consumes: `User` model (FK user_id)
- Produces: `NfcePreview` model with `token`, `status`, `estabelecimento_json`, `itens_json`, `chave_acesso`, `valor_total`, `data_expiracao`

- [ ] **Step 1: Create migration**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nfce_previews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('token')->unique();
            $table->json('estabelecimento_json');
            $table->json('itens_json');
            $table->string('chave_acesso', 44);
            $table->decimal('valor_total', 10, 2);
            $table->timestamp('data_expiracao');
            $table->string('status')->default('pending'); // pending | ready | expired | used
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nfce_previews');
    }
};
```

- [ ] **Step 2: Run migration**

```bash
php artisan migrate:fresh --env=testing
php artisan migrate
```

- [ ] **Step 3: Create NfcePreview model**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NfcePreview extends Model
{
    protected $table = 'nfce_previews';

    protected $fillable = [
        'user_id', 'token', 'estabelecimento_json', 'itens_json',
        'chave_acesso', 'valor_total', 'data_expiracao', 'status', 'error_message',
    ];

    protected function casts(): array
    {
        return [
            'estabelecimento_json' => 'array',
            'itens_json' => 'array',
            'valor_total' => 'decimal:2',
            'data_expiracao' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isReady(): bool
    {
        return $this->status === 'ready';
    }

    public function isExpired(): bool
    {
        return $this->status === 'expired' || $this->data_expiracao->isPast();
    }
}
```

- [ ] **Step 4: Create NfcePreviewFactory**

```php
<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class NfcePreviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'token' => (string) Str::uuid(),
            'estabelecimento_json' => [
                'cnpj' => fake()->cnpj(false),
                'nome' => 'SUPERMERCADO ' . fake()->company(),
                'endereco' => fake()->streetAddress(),
            ],
            'itens_json' => [
                [
                    'ean' => '7891000100101',
                    'nome' => 'ARROZ TIO JOAO 5KG',
                    'quantidade' => 1,
                    'valor_unitario' => 25.90,
                    'valor_total' => 25.90,
                ],
            ],
            'chave_acesso' => fake()->numerify('352006###########55##00##########115151##########'),
            'valor_total' => 125.40,
            'data_expiracao' => now()->addMinutes(30),
            'status' => 'ready',
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => 'pending']);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'status' => 'expired',
            'data_expiracao' => now()->subMinute(),
        ]);
    }
}
```

- [ ] **Step 5: Verify model loads**

```bash
php artisan tinker --execute="(new App\Models\NfcePreview())->getTable(); echo 'NfcePreview OK\n';"
```

- [ ] **Step 6: Commit**

```bash
git add database/migrations/2026_07_28_150309_create_nfce_previews_table.php app/Models/NfcePreview.php database/factories/NfcePreviewFactory.php
git commit -m "feat: add nfce_previews migration, model and factory"
```

---

### Task 2: NfceParserService (TDD)

**Files:**
- Create: `tests/Fixtures/nfce.xml`
- Create: `app/Services/Nfce/NfceParserService.php`
- Create: `tests/Feature/Nfce/NfceParserServiceTest.php`

**Interfaces:**
- Consumes: XML string
- Produces: `array` with keys: `estabelecimento` (cnpj, nome, endereco), `itens` (array of ean, nome, quantidade, valor_unitario, valor_total), `valor_total`, `chave_acesso`, `numero_nf`, `data_emissao`

- [ ] **Step 1: Create NFC-e XML fixture**

```xml
<?xml version="1.0" encoding="UTF-8"?>
<nfeProc xmlns="http://www.portalfiscal.inf.br/nfe">
  <NFe>
    <infNFe Id="NFe35200600012345678900550010000000011515100001">
      <ide>
        <cUF>35</cUF>
        <nNF>1</nNF>
        <dhEmi>2026-07-28T12:00:00-03:00</dhEmi>
        <tpNF>1</tpNF>
      </ide>
      <emit>
        <CNPJ>11222333000181</CNPJ>
        <xNome>SUPERMERCADO BOM PRECO LTDA</xNome>
        <xFant>SUPERMERCADO BOM PRECO</xFant>
        <enderEmit>
          <xLgr>RUA DAS FLORES</xLgr>
          <nro>150</nro>
          <xBairro>CENTRO</xBairro>
          <xMun>SAO PAULO</xMun>
          <UF>SP</UF>
          <CEP>01001000</CEP>
        </enderEmit>
      </emit>
      <dest>
        <CNPJ>99888777000155</CNPJ>
        <xNome>CONSUMIDOR FINAL</xNome>
      </dest>
      <det n="1">
        <prod>
          <cProd>101</cProd>
          <cEAN>7891000100101</cEAN>
          <xProd>ARROZ TIO JOAO 5KG</xProd>
          <NCM>100620</NCM>
          <CFOP>5405</CFOP>
          <uCom>UN</uCom>
          <qCom>2.000</qCom>
          <vUnCom>25.90</vUnCom>
          <vProd>51.80</vProd>
          <cEANTrib>7891000100101</cEANTrib>
          <uTrib>UN</uTrib>
          <qTrib>2.000</qTrib>
          <vUnTrib>25.90</vUnTrib>
          <indTot>1</indTot>
        </prod>
      </det>
      <det n="2">
        <prod>
          <cProd>202</cProd>
          <cEAN>7892000200202</cEAN>
          <xProd>FEIJAO CARIOCA TIPO 1KG</xProd>
          <NCM>071333</NCM>
          <CFOP>5405</CFOP>
          <uCom>UN</uCom>
          <qCom>3.000</qCom>
          <vUnCom>8.50</vUnCom>
          <vProd>25.50</vProd>
          <cEANTrib>7892000200202</cEANTrib>
          <uTrib>UN</uTrib>
          <qTrib>3.000</qTrib>
          <vUnTrib>8.50</vUnTrib>
          <indTot>1</indTot>
        </prod>
      </det>
      <det n="3">
        <prod>
          <cProd>303</cProd>
          <cEAN>SEM GTIN</cEAN>
          <xProd>PAO FRANCES KG</xProd>
          <NCM>190590</NCM>
          <CFOP>5405</CFOP>
          <uCom>KG</uCom>
          <qCom>0.500</qCom>
          <vUnCom>12.00</vUnCom>
          <vProd>6.00</vProd>
          <cEANTrib>SEM GTIN</cEANTrib>
          <uTrib>KG</uTrib>
          <qTrib>0.500</qTrib>
          <vUnTrib>12.00</vUnTrib>
          <indTot>1</indTot>
        </prod>
      </det>
      <total>
        <ICMSTot>
          <vBC>83.30</vBC>
          <vICMS>8.33</vICMS>
          <vProd>83.30</vProd>
          <vNF>83.30</vNF>
        </ICMSTot>
      </total>
    </infNFe>
  </NFe>
</nfeProc>
```

Create at `tests/Fixtures/nfce.xml`

- [ ] **Step 2: Write the failing test**

```php
<?php

namespace Tests\Feature\Nfce;

use App\Services\Nfce\NfceParserService;
use Tests\TestCase;

class NfceParserServiceTest extends TestCase
{
    private NfceParserService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new NfceParserService();
    }

    public function test_parse_xml_returns_estabelecimento(): void
    {
        $xml = file_get_contents(base_path('tests/Fixtures/nfce.xml'));
        $result = $this->service->parse($xml);

        $this->assertArrayHasKey('estabelecimento', $result);
        $this->assertEquals('11222333000181', $result['estabelecimento']['cnpj']);
        $this->assertEquals('SUPERMERCADO BOM PRECO', $result['estabelecimento']['nome']);
        $this->assertStringContainsString('RUA DAS FLORES', $result['estabelecimento']['endereco']);
    }

    public function test_parse_xml_returns_itens(): void
    {
        $xml = file_get_contents(base_path('tests/Fixtures/nfce.xml'));
        $result = $this->service->parse($xml);

        $this->assertCount(3, $result['itens']);

        $this->assertEquals('7891000100101', $result['itens'][0]['ean']);
        $this->assertEquals('ARROZ TIO JOAO 5KG', $result['itens'][0]['nome']);
        $this->assertEquals(2.0, $result['itens'][0]['quantidade']);
        $this->assertEquals(25.90, $result['itens'][0]['valor_unitario']);
        $this->assertEquals(51.80, $result['itens'][0]['valor_total']);

        $this->assertEquals('7892000200202', $result['itens'][1]['ean']);
        $this->assertEquals('FEIJAO CARIOCA TIPO 1KG', $result['itens'][1]['nome']);

        $this->assertNull($result['itens'][2]['ean']);
        $this->assertEquals('PAO FRANCES KG', $result['itens'][2]['nome']);
    }

    public function test_parse_xml_returns_valor_total(): void
    {
        $xml = file_get_contents(base_path('tests/Fixtures/nfce.xml'));
        $result = $this->service->parse($xml);

        $this->assertEquals(83.30, $result['valor_total']);
    }

    public function test_parse_xml_returns_chave_acesso(): void
    {
        $xml = file_get_contents(base_path('tests/Fixtures/nfce.xml'));
        $result = $this->service->parse($xml);

        $this->assertNotEmpty($result['chave_acesso']);
    }

    public function test_parse_xml_sem_ean_retorna_null(): void
    {
        $xml = file_get_contents(base_path('tests/Fixtures/nfce.xml'));
        $result = $this->service->parse($xml);

        $this->assertNull($result['itens'][2]['ean']);
    }
}
```

- [ ] **Step 3: Run test to verify it fails**

```bash
php artisan test --filter=NfceParserServiceTest --env=testing
```
Expected: Class "App\Services\Nfce\NfceParserService" not found

- [ ] **Step 4: Implement NfceParserService**

```php
<?php

namespace App\Services\Nfce;

use SimpleXMLElement;

class NfceParserService
{
    private const NS = 'http://www.portalfiscal.inf.br/nfe';

    public function parse(string $xml): array
    {
        $nfe = simplexml_load_string($xml);
        $nfe->registerXPathNamespace('nfe', self::NS);

        $infNFe = $nfe->children(self::NS)->NFe->children(self::NS)->infNFe;

        $estabelecimento = $this->extrairEstabelecimento($infNFe);
        $itens = $this->extrairItens($infNFe);
        $valorTotal = (float) $infNFe->total->ICMSTot->vNF;

        $chaveAcesso = $this->extrairChaveAcesso($infNFe);

        return [
            'estabelecimento' => $estabelecimento,
            'itens' => $itens,
            'valor_total' => $valorTotal,
            'chave_acesso' => $chaveAcesso,
            'numero_nf' => (int) $infNFe->ide->nNF,
            'data_emissao' => (string) $infNFe->ide->dhEmi,
        ];
    }

    private function extrairEstabelecimento(SimpleXMLElement $infNFe): array
    {
        $emit = $infNFe->emit;

        $endereco = '';
        if ($emit->enderEmit) {
            $parts = [];
            if ($emit->enderEmit->xLgr) $parts[] = (string) $emit->enderEmit->xLgr;
            if ($emit->enderEmit->nro) $parts[] = (string) $emit->enderEmit->nro;
            if ($emit->enderEmit->xBairro) $parts[] = (string) $emit->enderEmit->xBairro;
            if ($emit->enderEmit->xMun) $parts[] = (string) $emit->enderEmit->xMun;
            if ($emit->enderEmit->UF) $parts[] = (string) $emit->enderEmit->UF;
            $endereco = implode(', ', $parts);
        }

        return [
            'cnpj' => preg_replace('/\D/', '', (string) $emit->CNPJ),
            'nome' => (string) ($emit->xFant ?: $emit->xNome),
            'nome_fiscal' => (string) $emit->xNome,
            'endereco' => $endereco,
        ];
    }

    private function extrairItens(SimpleXMLElement $infNFe): array
    {
        $itens = [];

        foreach ($infNFe->det as $det) {
            $prod = $det->prod;

            $ean = (string) $prod->cEAN;
            if ($ean === '' || strtoupper($ean) === 'SEM GTIN') {
                $ean = null;
            }

            $itens[] = [
                'ean' => $ean,
                'nome' => (string) $prod->xProd,
                'quantidade' => (float) $prod->qCom,
                'valor_unitario' => (float) $prod->vUnCom,
                'valor_total' => (float) $prod->vProd,
            ];
        }

        return $itens;
    }

    private function extrairChaveAcesso(SimpleXMLElement $infNFe): string
    {
        $id = (string) $infNFe['Id'];

        return str_replace('NFe', '', $id);
    }
}
```

- [ ] **Step 5: Create directory for Nfce tests**

```bash
mkdir -p tests/Feature/Nfce
```

- [ ] **Step 6: Run tests to verify they pass**

```bash
php artisan test --filter=NfceParserServiceTest --env=testing
```
Expected: All 5 tests pass

- [ ] **Step 7: Commit**

```bash
git add tests/Fixtures/nfce.xml app/Services/Nfce/NfceParserService.php tests/Feature/Nfce/NfceParserServiceTest.php
git commit -m "feat: add NfceParserService with tests"
```

---

### Task 3: NfceFetchService + FetchNfceXmlJob (TDD)

**Files:**
- Create: `app/Services/Nfce/NfceFetchService.php`
- Create: `app/Jobs/FetchNfceXmlJob.php`
- Create: `tests/Feature/Nfce/FetchNfceXmlJobTest.php`

**Interfaces:**
- Consumes: `NfceParserService`, `NfcePreview` model, HTTP client
- Produces: `FetchNfceXmlJob` (dispatched with user_id + chave_acesso), creates NfcePreview on success/failure

- [ ] **Step 1: Write failing test**

```php
<?php

namespace Tests\Feature\Nfce;

use App\Jobs\FetchNfceXmlJob;
use App\Models\NfcePreview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class FetchNfceXmlJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_baixa_xml_e_atualiza_preview_ready(): void
    {
        $user = User::factory()->create();
        $xml = file_get_contents(base_path('tests/Fixtures/nfce.xml'));
        $chave = '35200600012345678900550010000000011515100001';
        $token = (string) \Illuminate\Support\Str::uuid();

        NfcePreview::factory()->create([
            'user_id' => $user->id,
            'token' => $token,
            'status' => 'pending',
        ]);

        Http::fake([
            '*' => Http::response($xml, 200),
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
        $token = (string) \Illuminate\Support\Str::uuid();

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
        $token = (string) \Illuminate\Support\Str::uuid();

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
```

- [ ] **Step 2: Run test to verify it fails**

```bash
php artisan test --filter=FetchNfceXmlJobTest --env=testing
```
Expected: Class "App\Jobs\FetchNfceXmlJob" not found

- [ ] **Step 3: Implement NfceFetchService**

```php
<?php

namespace App\Services\Nfce;

use Illuminate\Support\Facades\Http;

class NfceFetchService
{
    public function fetch(string $chaveAcesso): string
    {
        $url = sprintf(
            'https://www.sefaz.rs.gov.br/NFCE/NFCE-COM.aspx?p=%s',
            $chaveAcesso
        );

        $response = Http::timeout(30)->get($url);

        if ($response->failed()) {
            throw new \RuntimeException(
                'Falha ao baixar NFC-e: HTTP ' . $response->status()
            );
        }

        $html = $response->body();

        // Extrair XML do HTML da página SEFAZ (codificado em base64 no parâmetro)
        preg_match('/var\s+xml\s*=\s*"([^"]+)"/', $html, $matches);

        if (empty($matches[1])) {
            throw new \RuntimeException('XML não encontrado na página da NFC-e');
        }

        $decoded = base64_decode($matches[1]);

        if ($decoded === false) {
            throw new \RuntimeException('Falha ao decodificar XML base64');
        }

        return $decoded;
    }

    public function buildUrl(string $chaveAcesso): string
    {
        return sprintf(
            'https://www.sefaz.rs.gov.br/NFCE/NFCE-COM.aspx?p=%s',
            $chaveAcesso
        );
    }
}
```

- [ ] **Step 4: Implement FetchNfceXmlJob**

```php
<?php

namespace App\Jobs;

use App\Models\NfcePreview;
use App\Models\User;
use App\Services\Nfce\NfceFetchService;
use App\Services\Nfce\NfceParserService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class FetchNfceXmlJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 60;

    public function __construct(
        public int $userId,
        public string $chaveAcesso,
        public string $token,
    ) {}

    public function handle(NfceParserService $parser): void
    {
        $preview = NfcePreview::where('token', $this->token)->first();

        if (!$preview) {
            return;
        }

        try {
            $fetchService = app(NfceFetchService::class);
            $xml = $fetchService->fetch($this->chaveAcesso);

            $dados = $parser->parse($xml);

            $preview->update([
                'estabelecimento_json' => $dados['estabelecimento'],
                'itens_json' => $dados['itens'],
                'valor_total' => $dados['valor_total'],
                'status' => 'ready',
            ]);
        } catch (\Throwable $e) {
            $preview->update([
                'status' => 'error',
                'error_message' => $e->getMessage(),
            ]);
        }
    }
}
```

- [ ] **Step 5: Update tests to match implementation — fix test_job_erro_ao_baixar_xml**

The job now handles errors internally and sets status to 'error'. The test was already written for that.

```bash
php artisan test --filter=FetchNfceXmlJobTest --env=testing
```
Expected: All 3 tests pass (the job handles errors and creates preview in all cases)

- [ ] **Step 6: Commit**

```bash
git add app/Services/Nfce/NfceFetchService.php app/Jobs/FetchNfceXmlJob.php tests/Feature/Nfce/FetchNfceXmlJobTest.php
git commit -m "feat: add NfceFetchService and FetchNfceXmlJob with tests"
```

---

### Task 4: CompraService + ConfirmarCompraService (TDD)

**Files:**
- Create: `app/Services/Compra/CompraService.php`
- Create: `app/Services/Nfce/ConfirmarCompraService.php`
- Create: `tests/Feature/ConfirmarCompraServiceTest.php`

**Interfaces:**
- Consumes: `NfcePreview` (token), `User`, `CriarTransacaoAction`, models Compra, Produto, Estabelecimento
- Produces: `Compra` model with `itens` relation

- [ ] **Step 1: Write failing test**

```php
<?php

namespace Tests\Feature\Nfce;

use App\Models\Compra;
use App\Models\Estabelecimento;
use App\Models\NfcePreview;
use App\Models\Produto;
use App\Models\CategoriaProduto;
use App\Models\User;
use App\Services\Nfce\ConfirmarCompraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConfirmarCompraServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirma_compra_sem_transacao(): void
    {
        $user = User::factory()->create();
        $preview = NfcePreview::factory()->create([
            'user_id' => $user->id,
            'status' => 'ready',
        ]);

        $service = app(ConfirmarCompraService::class);
        $compra = $service->confirmar($user, $preview->token, [
            'vincular_despesa' => false,
        ]);

        $this->assertInstanceOf(Compra::class, $compra);
        $this->assertEquals($user->id, $compra->user_id);
        $this->assertNull($compra->transacao_id);
        $this->assertEquals('used', $preview->fresh()->status);
    }

    public function test_confirma_compra_cria_estabelecimento_se_nao_existe(): void
    {
        $user = User::factory()->create();
        $preview = NfcePreview::factory()->create([
            'user_id' => $user->id,
            'status' => 'ready',
            'estabelecimento_json' => [
                'cnpj' => '11222333000181',
                'nome' => 'SUPERMERCADO BOM PRECO',
                'nome_fiscal' => 'SUPERMERCADO BOM PRECO LTDA',
                'endereco' => 'RUA DAS FLORES, 150, CENTRO, SAO PAULO, SP',
            ],
        ]);

        $service = app(ConfirmarCompraService::class);
        $service->confirmar($user, $preview->token, [
            'vincular_despesa' => false,
        ]);

        $estabelecimento = Estabelecimento::where('cnpj', '11222333000181')->first();

        $this->assertNotNull($estabelecimento);
        $this->assertEquals('SUPERMERCADO BOM PRECO', $estabelecimento->nome);
    }

    public function test_confirma_compra_reusa_estabelecimento_existente(): void
    {
        $user = User::factory()->create();
        $estabelecimento = Estabelecimento::factory()->create([
            'cnpj' => '11222333000181',
            'nome' => 'MEU SUPERMERCADO',
        ]);

        $preview = NfcePreview::factory()->create([
            'user_id' => $user->id,
            'status' => 'ready',
            'estabelecimento_json' => [
                'cnpj' => '11222333000181',
                'nome' => 'SUPERMERCADO BOM PRECO',
            ],
        ]);

        $service = app(ConfirmarCompraService::class);
        $service->confirmar($user, $preview->token, [
            'vincular_despesa' => false,
        ]);

        $this->assertEquals(1, Estabelecimento::count());
        $compra = Compra::first();
        $this->assertEquals($estabelecimento->id, $compra->estabelecimento_id);
    }

    public function test_confirma_compra_cria_produtos_dedup_por_ean(): void
    {
        $user = User::factory()->create();

        Produto::factory()->create([
            'user_id' => $user->id,
            'ean' => '7891000100101',
            'nome' => 'ARROZ TIO JOAO 5KG',
        ]);

        $preview = NfcePreview::factory()->create([
            'user_id' => $user->id,
            'status' => 'ready',
            'estabelecimento_json' => [
                'cnpj' => '11222333000181',
                'nome' => 'MERCADO TESTE',
            ],
            'itens_json' => [
                [
                    'ean' => '7891000100101',
                    'nome' => 'ARROZ TIO JOAO 5KG',
                    'quantidade' => 2,
                    'valor_unitario' => 25.90,
                    'valor_total' => 51.80,
                ],
            ],
            'valor_total' => 51.80,
        ]);

        $service = app(ConfirmarCompraService::class);
        $service->confirmar($user, $preview->token, [
            'vincular_despesa' => false,
        ]);

        $this->assertEquals(1, Produto::count());
        $compra = Compra::first();
        $item = $compra->itens->first();
        $this->assertEquals(2.0, (float) $item->quantidade);
    }

    public function test_confirma_compra_aplica_regra_categorizacao(): void
    {
        $user = User::factory()->create();
        $categoria = CategoriaProduto::factory()->create([
            'user_id' => $user->id,
            'nome' => 'ALIMENTACAO',
        ]);

        $preview = NfcePreview::factory()->create([
            'user_id' => $user->id,
            'status' => 'ready',
            'estabelecimento_json' => [
                'cnpj' => '11222333000181',
                'nome' => 'MERCADO TESTE',
            ],
            'itens_json' => [
                [
                    'ean' => null,
                    'nome' => 'ARROZ TIO JOAO 5KG',
                    'quantidade' => 1,
                    'valor_unitario' => 25.90,
                    'valor_total' => 25.90,
                ],
            ],
            'valor_total' => 25.90,
        ]);

        $service = app(ConfirmarCompraService::class);
        $compra = $service->confirmar($user, $preview->token, [
            'vincular_despesa' => false,
            'categorias_produtos' => [
                'ARROZ TIO JOAO 5KG' => $categoria->id,
            ],
        ]);

        $produto = Produto::first();
        $this->assertEquals($categoria->id, $produto->categoria_produto_id);
    }

    public function test_preview_expirado_retorna_erro(): void
    {
        $user = User::factory()->create();
        $preview = NfcePreview::factory()->expired()->create([
            'user_id' => $user->id,
        ]);

        $service = app(ConfirmarCompraService::class);

        $this->expectException(\RuntimeException::class);
        $service->confirmar($user, $preview->token, [
            'vincular_despesa' => false,
        ]);
    }

    public function test_preview_outro_usuario_retorna_erro(): void
    {
        $user = User::factory()->create();
        $outro = User::factory()->create();
        $preview = NfcePreview::factory()->create([
            'user_id' => $outro->id,
            'status' => 'ready',
        ]);

        $service = app(ConfirmarCompraService::class);

        $this->expectException(\RuntimeException::class);
        $service->confirmar($user, $preview->token, [
            'vincular_despesa' => false,
        ]);
    }
}
```

- [ ] **Step 2: Create ProdutoFactory and EstabelecimentoFactory**

```php
<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProdutoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nome' => strtoupper(fake()->word() . ' ' . fake()->word()),
            'ean' => null,
        ];
    }
}
```

```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class EstabelecimentoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => fake()->company(),
            'cnpj' => fake()->numerify('##############'),
        ];
    }
}
```

```php
<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CategoriaProdutoFactory extends Factory
{
    protected $model = \App\Models\CategoriaProduto::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nome' => fake()->word(),
        ];
    }
}
```

- [ ] **Step 3: Run tests to verify they fail**

```bash
php artisan test --filter=ConfirmarCompraServiceTest --env=testing
```
Expected: Class "App\Services\Nfce\ConfirmarCompraService" not found

- [ ] **Step 4: Implement CompraService**

```php
<?php

namespace App\Services\Compra;

use App\Models\Compra;
use App\Models\Estabelecimento;
use App\Models\Produto;
use App\Models\User;

class CompraService
{
    public function buscarOuCriarEstabelecimento(array $dados): Estabelecimento
    {
        if (!empty($dados['cnpj'])) {
            $estabelecimento = Estabelecimento::where('cnpj', $dados['cnpj'])->first();
            if ($estabelecimento) {
                return $estabelecimento;
            }
        }

        return Estabelecimento::create([
            'nome' => $dados['nome'] ?? 'Desconhecido',
            'nome_fiscal' => $dados['nome_fiscal'] ?? null,
            'cnpj' => $dados['cnpj'] ?? null,
            'endereco' => $dados['endereco'] ?? null,
        ]);
    }

    public function buscarOuCriarProduto(User $user, array $dadosItem, ?int $categoriaId = null): Produto
    {
        if (!empty($dadosItem['ean'])) {
            $produto = Produto::where('user_id', $user->id)
                ->where('ean', $dadosItem['ean'])
                ->first();

            if ($produto) {
                return $produto;
            }
        }

        return Produto::create([
            'user_id' => $user->id,
            'nome' => $dadosItem['nome'],
            'ean' => $dadosItem['ean'] ?? null,
            'categoria_produto_id' => $categoriaId,
        ]);
    }
}
```

- [ ] **Step 5: Implement ConfirmarCompraService**

```php
<?php

namespace App\Services\Nfce;

use App\Models\Compra;
use App\Models\NfcePreview;
use App\Models\User;
use App\Services\Compra\CompraService;
use Illuminate\Support\Facades\DB;

class ConfirmarCompraService
{
    public function __construct(
        private CompraService $compraService,
    ) {}

    public function confirmar(User $user, string $token, array $dados): Compra
    {
        $preview = NfcePreview::where('token', $token)->first();

        if (!$preview) {
            throw new \RuntimeException('Preview não encontrado.');
        }

        if ($preview->user_id !== $user->id) {
            throw new \RuntimeException('Preview não pertence a este usuário.');
        }

        if ($preview->isExpired()) {
            $preview->update(['status' => 'expired']);
            throw new \RuntimeException('Preview expirado. Faça uma nova importação.');
        }

        if (!$preview->isReady()) {
            throw new \RuntimeException('Preview ainda não está pronto.');
        }

        $estabelecimentoData = $preview->estabelecimento_json;
        $itens = $preview->itens_json;
        $categorias = $dados['categorias_produtos'] ?? [];

        return DB::transaction(function () use ($user, $preview, $estabelecimentoData, $itens, $categorias, $dados) {
            $estabelecimento = $this->compraService->buscarOuCriarEstabelecimento($estabelecimentoData);

            $compra = Compra::create([
                'user_id' => $user->id,
                'estabelecimento_id' => $estabelecimento->id,
                'transacao_id' => null,
                'data_compra' => now(),
                'valor_total' => $preview->valor_total,
                'desconto' => 0,
                'chave_acesso_nfce' => $preview->chave_acesso,
            ]);

            foreach ($itens as $item) {
                $categoriaId = $categorias[$item['nome']] ?? null;

                $produto = $this->compraService->buscarOuCriarProduto($user, $item, $categoriaId);

                $compra->itens()->create([
                    'produto_id' => $produto->id,
                    'quantidade' => $item['quantidade'],
                    'valor_unitario' => $item['valor_unitario'],
                    'valor_total' => $item['valor_total'],
                ]);
            }

            $preview->update(['status' => 'used']);

            return $compra->load('itens', 'estabelecimento');
        });
    }
}
```

- [ ] **Step 6: Run tests**

```bash
php artisan test --filter=ConfirmarCompraServiceTest --env=testing
```
Expected: All 6 tests pass

- [ ] **Step 7: Commit**

```bash
git add database/factories/ProdutoFactory.php database/factories/EstabelecimentoFactory.php database/factories/CategoriaProdutoFactory.php app/Services/Compra/CompraService.php app/Services/Nfce/ConfirmarCompraService.php tests/Feature/Nfce/ConfirmarCompraServiceTest.php
git commit -m "feat: add CompraService and ConfirmarCompraService with tests"
```

---

### Task 5: CompraController + API Routes (TDD)

**Files:**
- Create: `app/Http/Controllers/Api/CompraController.php`
- Create: `app/Http/Requests/PreviewNfceRequest.php`
- Create: `app/Http/Requests/ConfirmarCompraRequest.php`
- Modify: `routes/api.php`
- Create: `tests/Feature/CompraApiTest.php`

**Interfaces:**
- Consumes: `FetchNfceXmlJob`, `ConfirmarCompraService`, `NfcePreview` model
- Produces: API endpoints

- [ ] **Step 1: Write failing test**

```php
<?php

namespace Tests\Feature;

use App\Models\NfcePreview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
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
            'status' => 'ready',
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/compras/preview/{$preview->token}");

        $response->assertStatus(200);
        $response->assertJson([
            'token' => $preview->token,
            'status' => 'ready',
        ]);
    }

    public function test_buscar_preview_outro_usuario_retorna_404(): void
    {
        $outro = User::factory()->create();
        $preview = NfcePreview::factory()->create([
            'user_id' => $outro->id,
            'status' => 'ready',
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/compras/preview/{$preview->token}");

        $response->assertStatus(404);
    }

    public function test_confirmar_compra(): void
    {
        $preview = NfcePreview::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'ready',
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
```

- [ ] **Step 2: Run test to verify it fails**

```bash
php artisan test --filter=CompraApiTest --env=testing
```

- [ ] **Step 3: Implement PreviewNfceRequest**

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PreviewNfceRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'chave_acesso' => 'required|string|size:44',
        ];
    }
}
```

- [ ] **Step 4: Implement ConfirmarCompraRequest**

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmarCompraRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'token' => 'required|uuid',
            'vincular_despesa' => 'boolean',
            'conta_id' => 'required_if:vincular_despesa,true|integer|exists:contas,id',
            'cartao_id' => 'required_if:vincular_despesa,true|integer|exists:cartoes_credito,id',
            'parcelas' => 'integer|min:1|max:48',
            'categorias_produtos' => 'array',
            'categorias_produtos.*' => 'integer|exists:categorias_produto,id',
        ];
    }
}
```

- [ ] **Step 5: Implement CompraController**

```php
<?php

namespace App\Http\Controllers\Api;

use App\Actions\Transacao\CriarTransacaoAction;
use App\Http\Requests\ConfirmarCompraRequest;
use App\Http\Requests\PreviewNfceRequest;
use App\Jobs\FetchNfceXmlJob;
use App\Models\Compra;
use App\Models\NfcePreview;
use App\Services\Nfce\ConfirmarCompraService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;

class CompraController extends Controller
{
    public function __construct(
        private ConfirmarCompraService $confirmarService,
    ) {}

    public function previewNfce(PreviewNfceRequest $request): JsonResponse
    {
        $token = (string) Str::uuid();

        NfcePreview::create([
            'user_id' => $request->user()->id,
            'token' => $token,
            'chave_acesso' => $request->chave_acesso,
            'estabelecimento_json' => [],
            'itens_json' => [],
            'valor_total' => 0,
            'data_expiracao' => now()->addMinutes(30),
            'status' => 'pending',
        ]);

        FetchNfceXmlJob::dispatch(
            $request->user()->id,
            $request->chave_acesso,
            $token,
        );

        return response()->json(['token' => $token], 202);
    }

    public function getPreview(string $token): JsonResponse
    {
        $preview = NfcePreview::where('token', $token)
            ->where('user_id', request()->user()->id)
            ->first();

        if (!$preview) {
            return response()->json(['message' => 'Preview não encontrado.'], 404);
        }

        if ($preview->isExpired() && $preview->status !== 'used') {
            $preview->update(['status' => 'expired']);
        }

        return response()->json([
            'token' => $preview->token,
            'status' => $preview->status,
            'estabelecimento' => $preview->estabelecimento_json,
            'itens' => $preview->itens_json,
            'valor_total' => (float) $preview->valor_total,
            'data_expiracao' => $preview->data_expiracao->toIso8601String(),
            'error_message' => $preview->error_message,
        ]);
    }

    public function confirmar(ConfirmarCompraRequest $request): JsonResponse
    {
        $compra = $this->confirmarService->confirmar(
            $request->user(),
            $request->token,
            $request->validated(),
        );

        return response()->json($compra->toArray(), 201);
    }

    public function index(): JsonResponse
    {
        $compras = Compra::with(['estabelecimento', 'itens.produto'])
            ->where('user_id', request()->user()->id)
            ->orderBy('data_compra', 'desc')
            ->get();

        return response()->json($compras);
    }

    public function show(Compra $compra): JsonResponse
    {
        if ($compra->user_id !== request()->user()->id) {
            return response()->json(['message' => 'Não autorizado.'], 403);
        }

        $compra->load(['estabelecimento', 'itens.produto', 'transacao']);

        return response()->json($compra);
    }

    public function storeManual(ConfirmarCompraRequest $request): JsonResponse
    {
        $compra = Compra::create([
            'user_id' => $request->user()->id,
            'estabelecimento_id' => $request->estabelecimento_id,
            'data_compra' => $request->data_compra ?? now(),
            'valor_total' => $request->valor_total,
            'desconto' => $request->desconto ?? 0,
            'forma_pagamento' => $request->forma_pagamento,
        ]);

        $compra->load(['estabelecimento', 'itens.produto']);

        return response()->json($compra, 201);
    }
}
```

- [ ] **Step 6: Update routes/api.php**

```php
<?php

use App\Http\Controllers\Api\AlertaController;
use App\Http\Controllers\Api\CategoriaController;
use App\Http\Controllers\Api\CompraController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\FaturaController;
use App\Http\Controllers\Api\LimitePessoalController;
use App\Http\Controllers\Api\ProjecaoController;
use App\Http\Controllers\Api\SaldoDisponivelController;
use App\Http\Controllers\Api\TransacaoController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/dashboard', DashboardController::class);

    Route::get('/saldo-disponivel', SaldoDisponivelController::class);

    Route::get('/limite-pessoal', [LimitePessoalController::class, 'index']);
    Route::post('/limite-pessoal', [LimitePessoalController::class, 'store']);

    Route::get('/transacoes', [TransacaoController::class, 'index']);
    Route::post('/transacoes', [TransacaoController::class, 'store']);
    Route::get('/transacoes/{transacao}', [TransacaoController::class, 'show']);
    Route::post('/transacoes/simular', [TransacaoController::class, 'simular']);

    Route::get('/faturas', [FaturaController::class, 'index']);
    Route::get('/faturas/atual', [FaturaController::class, 'atual']);
    Route::get('/faturas/projetada', [FaturaController::class, 'projetada']);
    Route::get('/faturas/todas', [FaturaController::class, 'todas']);
    Route::get('/faturas/{fatura}', [FaturaController::class, 'show']);
    Route::post('/faturas/{fatura}/pagar', [FaturaController::class, 'pagar']);

    Route::get('/projecao', ProjecaoController::class);

    Route::get('/categorias', CategoriaController::class);
    Route::get('/categorias/arvore', [CategoriaController::class, 'arvore']);
    Route::post('/categorias/{categoria}/mover', [CategoriaController::class, 'mover']);

    Route::get('/alertas', AlertaController::class);

    // Compras e NFC-e
    Route::post('/compras/preview-nfce', [CompraController::class, 'previewNfce']);
    Route::get('/compras/preview/{token}', [CompraController::class, 'getPreview']);
    Route::post('/compras/confirmar', [CompraController::class, 'confirmar']);
    Route::get('/compras', [CompraController::class, 'index']);
    Route::get('/compras/{compra}', [CompraController::class, 'show']);
    Route::post('/compras', [CompraController::class, 'storeManual']);
});
```

- [ ] **Step 7: Run tests**

```bash
php artisan test --filter=CompraApiTest --env=testing
```
Expected: All tests pass

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/Api/CompraController.php app/Http/Requests/PreviewNfceRequest.php app/Http/Requests/ConfirmarCompraRequest.php routes/api.php tests/Feature/CompraApiTest.php
git commit -m "feat: add CompraController, API routes and tests"
```

---

### Task 6: Filament Resources

**Files:**
- Create: `app/Filament/Resources/CompraResource.php`
- Create: `app/Filament/Resources/ProdutoResource.php`
- Create: `app/Filament/Resources/EstabelecimentoResource.php`
- Create: `app/Filament/Resources/CategoriaProdutoResource.php`
- Create: `app/Filament/Resources/RegraCategorizacaoResource.php`

**Interfaces:**
- Consumes: Models Compra, Produto, Estabelecimento, CategoriaProduto, RegraCategorizacao
- Produces: Filament CRUD panels

- [ ] **Step 1: Create CompraResource**

```php
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CompraResource\Pages;
use App\Models\Compra;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CompraResource extends Resource
{
    protected static ?string $model = Compra::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                Forms\Components\Select::make('estabelecimento_id')
                    ->relationship('estabelecimento', 'nome')
                    ->required(),
                Forms\Components\Select::make('transacao_id')
                    ->relationship('transacao', 'id')
                    ->nullable(),
                Forms\Components\DatePicker::make('data_compra')
                    ->required(),
                Forms\Components\TextInput::make('valor_total')
                    ->numeric()
                    ->required(),
                Forms\Components\TextInput::make('desconto')
                    ->numeric()
                    ->default(0),
                Forms\Components\TextInput::make('forma_pagamento'),
                Forms\Components\TextInput::make('chave_acesso_nfce')
                    ->maxLength(44),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('estabelecimento.nome')
                    ->label('Estabelecimento')
                    ->searchable(),
                Tables\Columns\TextColumn::make('data_compra')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('valor_total')
                    ->money('BRL')
                    ->sortable(),
                Tables\Columns\TextColumn::make('itens_count')
                    ->label('Itens')
                    ->counts('itens'),
                Tables\Columns\IconColumn::make('transacao_id')
                    ->label('Vinculado')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('estabelecimento')
                    ->relationship('estabelecimento', 'nome'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCompras::route('/'),
            'create' => Pages\CreateCompra::route('/create'),
            'edit' => Pages\EditCompra::route('/{record}/edit'),
        ];
    }
}
```

- [ ] **Step 2: Create CompraResource pages**

Create directory `app/Filament/Resources/CompraResource/Pages/`

```php
<?php

namespace App\Filament\Resources\CompraResource\Pages;

use App\Filament\Resources\CompraResource;
use Filament\Resources\Pages\ListRecords;

class ListCompras extends ListRecords
{
    protected static string $resource = CompraResource::class;
}
```

```php
<?php

namespace App\Filament\Resources\CompraResource\Pages;

use App\Filament\Resources\CompraResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCompra extends CreateRecord
{
    protected static string $resource = CompraResource::class;
}
```

```php
<?php

namespace App\Filament\Resources\CompraResource\Pages;

use App\Filament\Resources\CompraResource;
use Filament\Resources\Pages\EditRecord;

class EditCompra extends EditRecord
{
    protected static string $resource = CompraResource::class;
}
```

- [ ] **Step 3: Create ProdutoResource**

```php
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProdutoResource\Pages;
use App\Models\Produto;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ProdutoResource extends Resource
{
    protected static ?string $model = Produto::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                Forms\Components\TextInput::make('nome')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('ean')
                    ->label('EAN')
                    ->maxLength(14)
                    ->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('codigo_interno'),
                Forms\Components\Select::make('categoria_produto_id')
                    ->label('Categoria')
                    ->relationship('categoria', 'nome')
                    ->nullable(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nome')
                    ->searchable(),
                Tables\Columns\TextColumn::make('ean')
                    ->label('EAN')
                    ->searchable(),
                Tables\Columns\TextColumn::make('categoria.nome')
                    ->label('Categoria'),
                Tables\Columns\TextColumn::make('compras_count')
                    ->label('Compras')
                    ->counts('compras'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('categoria')
                    ->relationship('categoria', 'nome'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProdutos::route('/'),
            'create' => Pages\CreateProduto::route('/create'),
            'edit' => Pages\EditProduto::route('/{record}/edit'),
        ];
    }
}
```

- [ ] **Step 4: Create EstabelecimentoResource**

```php
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EstabelecimentoResource\Pages;
use App\Models\Estabelecimento;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class EstabelecimentoResource extends Resource
{
    protected static ?string $model = Estabelecimento::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('nome')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('nome_fiscal')
                    ->maxLength(255),
                Forms\Components\TextInput::make('cnpj')
                    ->maxLength(18)
                    ->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('endereco')
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nome')
                    ->searchable(),
                Tables\Columns\TextColumn::make('cnpj')
                    ->searchable(),
                Tables\Columns\TextColumn::make('compras_count')
                    ->label('Compras')
                    ->counts('compras'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEstabelecimentos::route('/'),
            'create' => Pages\CreateEstabelecimento::route('/create'),
            'edit' => Pages\EditEstabelecimento::route('/{record}/edit'),
        ];
    }
}
```

- [ ] **Step 5: Create CategoriaProdutoResource**

```php
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoriaProdutoResource\Pages;
use App\Models\CategoriaProduto;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CategoriaProdutoResource extends Resource
{
    protected static ?string $model = CategoriaProduto::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';
    protected static ?string $navigationGroup = 'Produtos';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('nome')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('icone')
                    ->maxLength(50),
                Forms\Components\ColorPicker::make('cor'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nome')
                    ->searchable(),
                Tables\Columns\ColorColumn::make('cor'),
                Tables\Columns\TextColumn::make('produtos_count')
                    ->label('Produtos')
                    ->counts('produtos'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCategoriaProdutos::route('/'),
            'create' => Pages\CreateCategoriaProduto::route('/create'),
            'edit' => Pages\EditCategoriaProduto::route('/{record}/edit'),
        ];
    }
}
```

- [ ] **Step 6: Create RegraCategorizacaoResource**

```php
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RegraCategorizacaoResource\Pages;
use App\Models\RegraCategorizacao;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RegraCategorizacaoResource extends Resource
{
    protected static ?string $model = RegraCategorizacao::class;

    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';
    protected static ?string $navigationGroup = 'Produtos';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('palavra_chave')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('categoria_produto_id')
                    ->label('Categoria')
                    ->relationship('categoria', 'nome')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('palavra_chave')
                    ->searchable(),
                Tables\Columns\TextColumn::make('categoria.nome')
                    ->label('Categoria'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRegraCategorizacaos::route('/'),
            'create' => Pages\CreateRegraCategorizacao::route('/create'),
            'edit' => Pages\EditRegraCategorizacao::route('/{record}/edit'),
        ];
    }
}
```

- [ ] **Step 7: Create page directories and classes for all resources**

Create these directories with List/Create/Edit pages for each resource (follow existing patterns in `app/Filament/Resources/`).

- [ ] **Step 8: Commit**

```bash
git add app/Filament/Resources/CompraResource.php app/Filament/Resources/ProdutoResource.php app/Filament/Resources/EstabelecimentoResource.php app/Filament/Resources/CategoriaProdutoResource.php app/Filament/Resources/RegraCategorizacaoResource.php app/Filament/Resources/*/Pages/
git commit -m "feat: add Filament resources for compras module"
```

---

### Task 7: Schedule cleanup + Product relationship + RegraCategorizacao model

- [ ] **Step 1: Add `compras()` relationship to Produto model**

```php
public function compras(): HasMany
{
    return $this->hasMany(CompraItem::class);
}
```

- [ ] **Step 2: Create RegraCategorizacao model (if not exists)**

Check if model exists first.

- [ ] **Step 3: Add schedule cleanup command to Kernel**

```php
// In routes/console.php or app/Console/Kernel.php
// Schedule: delete expired/used nfce_previews older than 24h
Schedule::command('model:prune', ['--model' => NfcePreview::class])->daily();
```

Or create a dedicated command:

```php
<?php

namespace App\Console\Commands;

use App\Models\NfcePreview;
use Illuminate\Console\Command;

class LimparNfcePreviews extends Command
{
    protected $signature = 'nfce:limpar-previews';
    protected $description = 'Remove previews expirados ou usados mais antigos que 24h';

    public function handle(): void
    {
        NfcePreview::whereIn('status', ['expired', 'used'])
            ->where('updated_at', '<', now()->subDay())
            ->delete();

        NfcePreview::where('data_expiracao', '<', now())
            ->where('status', '!=', 'used')
            ->update(['status' => 'expired']);
    }
}
```

- [ ] **Step 4: Commit**

```bash
git add app/Console/Commands/LimparNfcePreviews.php
git commit -m "feat: add NFCE preview cleanup command"
```

---

### Task 8: NFC-e real XML fixture + integration test

- [ ] **Step 1: The fixture `tests/Fixtures/nfce.xml` already exists from Task 2**

- [ ] **Step 2: Create an integration test that simulates the full import flow**

```php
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

        // Simula download do XML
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
        $job = new \App\Jobs\FetchNfceXmlJob($user->id, '35200600012345678900550010000000011515100001', $token);
        $job->handle(app(\App\Services\Nfce\NfceParserService::class));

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
```

- [ ] **Step 3: Run integration test**

```bash
php artisan test --filter=NfceImportIntegrationTest --env=testing
```

- [ ] **Step 4: Commit**

```bash
git add tests/Feature/Nfce/NfceImportIntegrationTest.php
git commit -m "test: add NFC-e full import integration test"
```
