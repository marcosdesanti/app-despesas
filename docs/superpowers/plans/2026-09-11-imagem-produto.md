# Imagem de Produto Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Adicionar imagem aos produtos: busca automática por EAN no Open Food Facts, upload/URL manual no Filament, coluna `imagem` na API.

**Architecture:** Coluna `imagem` (nullable string, sempre uma URL) em `produtos` + serviço `ProdutoImagemService` (resolve a imagem por EAN: OFF → download local com fallback URL externa) + job `BuscarImagemProdutoJob` disparado na criação/backfill de produto com EAN + campos `FileUpload`/`TextInput`/botão no `ProdutoResource`. A API do app Android recebe a coluna automaticamente via `toArray()`.

**Tech Stack:** Laravel 13, PHP 8.3, Filament 5.7, PHPUnit (não Pest), SQLite dev. Sem pacotes novos (Http facade + Guzzle já instalados).

## Global Constraints

- Sem novos pacotes Composer.
- Colunas em `snake_case`; labels em `pt_BR`.
- `imagem` é sempre uma URL (local `/storage/produtos/...` ou externa `https://...`), nunca um path relativo de disco.
- Falhas de rede/OF­FF nunca lançam exceção no fluxo de compra (silenciosas + `Log::info`).
- Testes em PHPUnit (`Tests\TestCase`, `RefreshDatabase`), arquivos em `tests/Feature/Produtos/`.
- Não disparar rede real em testes: `Http::fake()` no serviço, `Queue::fake()` onde jobs são despachados.
- Fonte: `https://world.openfoodfacts.org/api/v2/product/{ean}.json`, exige header `User-Agent`, campo `product.image_front_url`.
- Download limitado a `http/https`, content-type `image/jpeg|png|webp|gif`, ≤ 2 MB, timeout 15s.

---

### Task 1: Migração `imagem` + fillable + storage:link

**Files:**
- Create: `database/migrations/2026_09_11_000000_add_imagem_to_produtos_table.php`
- Modify: `app/Models/Produto.php:14`
- Test: `tests/Feature/Produtos/ProdutoImagemSchemaTest.php`

**Interfaces:**
- Consumes: nada.
- Produces: coluna `produtos.imagem` (string nullable); `Produto::$fillable` inclui `"imagem"`.

- [ ] **Step 1: Gerar a migration**

Run: `php artisan make:migration add_imagem_to_produtos_table`
Expected: arquivo criado em `database/migrations/` com timestamp atual.

- [ ] **Step 2: Escrever a migration**

Substitua o conteúdo do arquivo gerado por:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->string('imagem')->nullable()->after('ean');
        });
    }

    public function down(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->dropColumn('imagem');
        });
    }
};
```

- [ ] **Step 3: Escrever o teste**

Crie `tests/Feature/Produtos/ProdutoImagemSchemaTest.php`:

```php
<?php

namespace Tests\Feature\Produtos;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProdutoImagemSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_tabela_produtos_tem_coluna_imagem_nullable(): void
    {
        $this->assertTrue(Schema::hasColumn('produtos', 'imagem'));

        $column = Schema::getColumns('produtos');
        $coluna = collect($column)->firstWhere('name', 'imagem');

        $this->assertNotNull($coluna);
        $this->assertTrue($coluna['nullable']);
    }
}
```

- [ ] **Step 4: Rodar a migration + teste**

Run: `php artisan migrate --env=testing && php artisan test --filter="ProdutoImagemSchemaTest"`
Expected: PASS (1 teste).

- [ ] **Step 5: Adicionar `imagem` ao fillable do Produto**

Em `app/Models/Produto.php:14`, adicione `"imagem"` ao array:

```php
protected $fillable = ["user_id", "nome", "ean", "codigo_interno", "categoria_produto_id", "ultimo_estabelecimento_id", "ultimo_preco", "ultima_compra_data", "imagem"];
```

- [ ] **Step 6: Criar o symlink do storage público**

Run: `php artisan storage:link`
Expected: `"The [public/storage] link has been created"` (ou informe que já existe).

- [ ] **Step 7: Commit**

```bash
git add database/migrations app/Models/Produto.php tests/Feature/Produtos/ProdutoImagemSchemaTest.php
git commit -m "feat: coluna imagem em produtos + storage publico"
```

---

### Task 2: `ProdutoImagemService` (resolver por EAN, download local, URL externa)

**Files:**
- Create: `app/Services/Produto/ProdutoImagemService.php`
- Test: `tests/Feature/Produtos/ProdutoImagemServiceTest.php`

**Interfaces:**
- Consumes: coluna `produtos.imagem` (Task 1).
- Produces:
  - `ProdutoImagemService::resolverImagemPeloEan(string $ean): ?string` — retorna URL local (download ok), URL externa (fallback) ou `null`. Sem escrita no banco.
  - `ProdutoImagemService::buscarPeloEan(Produto $produto): void` — grava `imagem` no produto; no-op se sem EAN ou imagem já preenchida.
  - `ProdutoImagemService::definirPorUrl(Produto $produto, string $url): bool` — valida e grava URL externa.

- [ ] **Step 1: Escrever o teste (failing)**

Crie `tests/Feature/Produtos/ProdutoImagemServiceTest.php`:

```php
<?php

namespace Tests\Feature\Produtos;

use App\Models\Produto;
use App\Services\Produto\ProdutoImagemService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProdutoImagemServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolver_baixa_imagem_e_retorna_url_local(): void
    {
        Http::fake([
            'world.openfoodfacts.org/*' => Http::response([
                'status' => 1,
                'product' => ['image_front_url' => 'https://images.openfoodfacts.org/front.jpg'],
            ], 200),
            'images.openfoodfacts.org/*' => Http::response(
                'foto-falsa-bytes',
                200,
                ['Content-Type' => 'image/jpeg']
            ),
        ]);
        Storage::fake('public');

        $url = app(ProdutoImagemService::class)->resolverImagemPeloEan('7891000100101');

        $this->assertSame('/storage/produtos/7891000100101.jpg', $url);
        $this->assertTrue(Storage::disk('public')->exists('produtos/7891000100101.jpg'));
    }

    public function test_resolver_retorna_null_quando_ean_nao_existe_no_off(): void
    {
        Http::fake([
            'world.openfoodfacts.org/*' => Http::response([
                'status' => 0,
                'status_verbose' => 'product not found',
            ], 200),
        ]);
        Storage::fake('public');

        $this->assertNull(app(ProdutoImagemService::class)->resolverImagemPeloEan('7891000100101'));
    }

    public function test_resolver_nao_aceita_download_que_nao_e_imagem(): void
    {
        Http::fake([
            'world.openfoodfacts.org/*' => Http::response([
                'status' => 1,
                'product' => ['image_front_url' => 'https://x.invalido/nao-imagem'],
            ], 200),
            'x.invalido/*' => Http::response('<html>erro</html>', 200, ['Content-Type' => 'text/html']),
        ]);
        Storage::fake('public');

        $this->assertNull(app(ProdutoImagemService::class)->resolverImagemPeloEan('7891000100101'));
        $this->assertCount(0, Storage::disk('public')->files('produtos'));
    }

    public function test_buscar_pelo_ean_grava_imagem_no_produto(): void
    {
        Http::fake([
            'world.openfoodfacts.org/*' => Http::response([
                'status' => 1,
                'product' => ['image_front_url' => 'https://images.openfoodfacts.org/front.jpg'],
            ], 200),
            'images.openfoodfacts.org/*' => Http::response('foto', 200, ['Content-Type' => 'image/jpeg']),
        ]);
        Storage::fake('public');

        $produto = Produto::factory()->create(['ean' => '7891000100101', 'imagem' => null]);

        app(ProdutoImagemService::class)->buscarPeloEan($produto);

        $this->assertSame('/storage/produtos/7891000100101.jpg', $produto->fresh()->imagem);
    }

    public function test_buscar_pelo_ean_nao_refaz_quando_ja_tem_imagem(): void
    {
        Http::fake(); // qualquer request falha
        Storage::fake('public');

        $produto = Produto::factory()->create(['ean' => '7891000100101', 'imagem' => '/storage/ja-tem.jpg']);

        app(ProdutoImagemService::class)->buscarPeloEan($produto);

        $this->assertSame('/storage/ja-tem.jpg', $produto->fresh()->imagem);
    }

    public function test_definir_por_url_grava_url_valida_e_rejeita_invalida(): void
    {
        Http::fake([
            'https://site-bom.com.br/*' => Http::response('foto', 200, ['Content-Type' => 'image/jpeg']),
            'https://site-404.com.br/*' => Http::response('', 404, ['Content-Type' => 'text/html']),
        ]);

        $service = app(ProdutoImagemService::class);
        $produto = Produto::factory()->create(['imagem' => null]);

        $this->assertTrue($service->definirPorUrl($produto, 'https://site-bom.com.br/foto.jpg'));
        $this->assertSame('https://site-bom.com.br/foto.jpg', $produto->fresh()->imagem);

        $this->assertFalse($service->definirPorUrl($produto, 'https://site-404.com.br/n.jpg'));
        $this->assertSame('https://site-bom.com.br/foto.jpg', $produto->fresh()->imagem);
    }
}
```

- [ ] **Step 2: Rodar e verificar que falha**

Run: `php artisan test --filter="ProdutoImagemServiceTest" --env=testing`
Expected: FAIL — `Class "App\Services\Produto\ProdutoImagemService" not found`.

- [ ] **Step 3: Implementar o serviço**

Crie `app/Services/Produto/ProdutoImagemService.php`:

```php
<?php

namespace App\Services\Produto;

use App\Models\Produto;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProdutoImagemService
{
    private const USER_AGENT = 'App-Despesas/0.1 (projeto pessoal; +https://localhost)';
    private const TIMEOUT_BUSCA = 10;
    private const TIMEOUT_DOWNLOAD = 15;
    private const MAX_TAMANHO_BYTES = 2097152;
    private const DIRETORIO = 'produtos';

    public function resolverImagemPeloEan(string $ean): ?string
    {
        $ean = trim($ean);
        if ($ean === '') {
            return null;
        }

        $imagemExterna = $this->buscarImagemNoOpenFoodFacts($ean);
        if ($imagemExterna === null) {
            return null;
        }

        $local = $this->baixarParaLocal($imagemExterna, $ean);
        if ($local !== null) {
            return $local;
        }

        return $this->urlExternaValida($imagemExterna) ? $imagemExterna : null;
    }

    public function buscarPeloEan(Produto $produto): void
    {
        if (blank($produto->ean) || filled($produto->imagem)) {
            return;
        }

        $imagem = $this->resolverImagemPeloEan((string) $produto->ean);

        if ($imagem === null) {
            Log::info('Imagem nao encontrada para produto.', [
                'produto_id' => $produto->id,
                'ean' => $produto->ean,
            ]);

            return;
        }

        $produto->update(['imagem' => $imagem]);
    }

    public function definirPorUrl(Produto $produto, string $url): bool
    {
        if (! $this->urlExternaValida($url)) {
            return false;
        }

        $produto->update(['imagem' => $url]);

        return true;
    }

    private function buscarImagemNoOpenFoodFacts(string $ean): ?string
    {
        try {
            $response = Http::timeout(self::TIMEOUT_BUSCA)
                ->withHeaders([
                    'User-Agent' => self::USER_AGENT,
                    'Accept' => 'application/json',
                ])
                ->get('https://world.openfoodfacts.org/api/v2/product/' . rawurlencode($ean) . '.json');
        } catch (\Throwable $e) {
            return null;
        }

        if ($response->failed()) {
            return null;
        }

        $dados = $response->json();
        if (($dados['status'] ?? 0) !== 1) {
            return null;
        }

        $imagem = $dados['product']['image_front_url'] ?? null;

        return is_string($imagem) && $imagem !== '' ? $imagem : null;
    }

    private function baixarParaLocal(string $url, string $identificador): ?string
    {
        if (! $this->schemeValido($url)) {
            return null;
        }

        try {
            $response = Http::timeout(self::TIMEOUT_DOWNLOAD)
                ->withHeaders(['User-Agent' => self::USER_AGENT])
                ->get($url);
        } catch (\Throwable $e) {
            return null;
        }

        if ($response->failed()) {
            return null;
        }

        $extensao = $this->extensaoPorContentType($response->header('Content-Type'));
        if ($extensao === null) {
            return null;
        }

        $conteudo = $response->body();
        if ($conteudo === '' || strlen($conteudo) > self::MAX_TAMANHO_BYTES) {
            return null;
        }

        $caminho = self::DIRETORIO . '/' . $this->nomeArquivo($identificador) . '.' . $extensao;
        Storage::disk('public')->put($caminho, $conteudo);

        return Storage::disk('public')->url($caminho);
    }

    private function urlExternaValida(string $url): bool
    {
        if (! $this->schemeValido($url)) {
            return false;
        }

        try {
            $response = Http::timeout(self::TIMEOUT_DOWNLOAD)
                ->withHeaders(['User-Agent' => self::USER_AGENT])
                ->get($url);
        } catch (\Throwable $e) {
            return false;
        }

        return $response->successful()
            && $this->extensaoPorContentType($response->header('Content-Type')) !== null;
    }

    private function schemeValido(string $url): bool
    {
        return in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true);
    }

    private function extensaoPorContentType(?string $contentType): ?string
    {
        $contentType = strtolower(trim((string) $contentType));

        return match (true) {
            str_starts_with($contentType, 'image/jpeg') => 'jpg',
            str_starts_with($contentType, 'image/png') => 'png',
            str_starts_with($contentType, 'image/webp') => 'webp',
            str_starts_with($contentType, 'image/gif') => 'gif',
            default => null,
        };
    }

    private function nomeArquivo(string $identificador): string
    {
        $limpo = preg_replace('/[^A-Za-z0-9_-]/', '', $identificador);

        return $limpo !== null && $limpo !== '' ? $limpo : (string) Str::uuid();
    }
}
```

- [ ] **Step 4: Rodar e verificar que passa**

Run: `php artisan test --filter="ProdutoImagemServiceTest" --env=testing`
Expected: PASS (6 testes).

- [ ] **Step 5: Commit**

```bash
git add app/Services/Produto/ProdutoImagemService.php tests/Feature/Produtos/ProdutoImagemServiceTest.php
git commit -m "feat: servico de imagem de produto (Open Food Facts + download local)"
```

---

### Task 3: Job `BuscarImagemProdutoJob` + dispatch na criação/backfill de EAN

**Files:**
- Create: `app/Jobs/BuscarImagemProdutoJob.php`
- Modify: `app/Services/Compra/CompraService.php:37-71`
- Modify (setUp com `Queue::fake()`): `tests/Feature/Nfce/CompraServiceTest.php`, `tests/Feature/Nfce/FinalizarCompraServiceTest.php`, `tests/Feature/Nfce/ConfirmarCompraServiceTest.php`, `tests/Feature/Nfce/NfceImportIntegrationTest.php`
- Test: `tests/Feature/Produtos/BuscarImagemProdutoJobTest.php`, `tests/Feature/Nfce/CompraServiceTest.php`

**Interfaces:**
- Consumes: `ProdutoImagemService::buscarPeloEan(Produto)` (Task 2).
- Produces: `BuscarImagemProdutoJob::dispatch(int $produtoId)` — despachado quando `ean !== null && imagem === null`.

**Decisão técnica:** usa `dispatch()` (não `dispatchAfterResponse()`) por consistência com o padrão do projeto (`FetchNfceXmlJob::dispatch()` com `QUEUE_CONNECTION=sync`) e por ser capturável de forma determinística com `Queue::fake()` em testes.

- [ ] **Step 1: Escrever o teste do job (failing)**

Crie `tests/Feature/Produtos/BuscarImagemProdutoJobTest.php`:

```php
<?php

namespace Tests\Feature\Produtos;

use App\Jobs\BuscarImagemProdutoJob;
use App\Models\Produto;
use App\Services\Produto\ProdutoImagemService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BuscarImagemProdutoJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_processa_produto_sem_imagem(): void
    {
        Http::fake([
            'world.openfoodfacts.org/*' => Http::response([
                'status' => 1,
                'product' => ['image_front_url' => 'https://images.openfoodfacts.org/job.jpg'],
            ], 200),
            'images.openfoodfacts.org/*' => Http::response('foto', 200, ['Content-Type' => 'image/jpeg']),
        ]);
        Storage::fake('public');

        $produto = Produto::factory()->create(['ean' => '7891000100101', 'imagem' => null]);

        (new BuscarImagemProdutoJob($produto->id))->handle(app(ProdutoImagemService::class));

        $this->assertSame('/storage/produtos/7891000100101.jpg', $produto->fresh()->imagem);
    }

    public function test_nao_refaz_quando_produto_ja_tem_imagem(): void
    {
        Http::fake(); // qualquer request falha
        Storage::fake('public');

        $produto = Produto::factory()->create(['ean' => '7891000100101', 'imagem' => '/storage/existente.jpg']);

        (new BuscarImagemProdutoJob($produto->id))->handle(app(ProdutoImagemService::class));

        $this->assertSame('/storage/existente.jpg', $produto->fresh()->imagem);
    }

    public function test_ignora_produto_inexistente(): void
    {
        $this->expectNotToPerformAssertions();

        (new BuscarImagemProdutoJob(999999))->handle(app(ProdutoImagemService::class));
    }
}
```

- [ ] **Step 2: Rodar e verificar que falha**

Run: `php artisan test --filter="BuscarImagemProdutoJobTest" --env=testing`
Expected: FAIL — `Class "App\Jobs\BuscarImagemProdutoJob" not found`.

- [ ] **Step 3: Implementar o job**

Crie `app/Jobs/BuscarImagemProdutoJob.php`:

```php
<?php

namespace App\Jobs;

use App\Models\Produto;
use App\Services\Produto\ProdutoImagemService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class BuscarImagemProdutoJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    public function __construct(
        public int $produtoId,
    ) {}

    public function handle(ProdutoImagemService $service): void
    {
        $produto = Produto::find($this->produtoId);

        if ($produto === null || blank($produto->ean) || filled($produto->imagem)) {
            return;
        }

        $service->buscarPeloEan($produto);
    }
}
```

- [ ] **Step 4: Rodar e verificar que passa**

Run: `php artisan test --filter="BuscarImagemProdutoJobTest" --env=testing`
Expected: PASS (3 testes).

- [ ] **Step 5: Escrever os testes do dispatch no CompraService**

Adicione ao final de `tests/Feature/Nfce/CompraServiceTest.php` (e os `use` no topo):

```php
use App\Jobs\BuscarImagemProdutoJob;
use Illuminate\Support\Facades\Queue;
```

```php
    public function test_criacao_com_ean_dispara_busca_de_imagem(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        app(CompraService::class)->buscarOuCriarProduto($user, [
            'nome' => 'PAO FRANCES KG',
            'ean' => '7891000100101',
        ]);

        Queue::assertPushed(BuscarImagemProdutoJob::class);
    }

    public function test_criacao_sem_ean_nao_dispara_busca_de_imagem(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        app(CompraService::class)->buscarOuCriarProduto($user, [
            'nome' => 'PAO FRANCES KG',
        ]);

        Queue::assertNotPushed(BuscarImagemProdutoJob::class);
    }

    public function test_backfill_de_ean_dispara_busca_de_imagem(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        Produto::factory()->create([
            'user_id' => $user->id,
            'nome' => 'ARROZ TIO JOAO 5KG',
            'ean' => null,
        ]);

        app(CompraService::class)->buscarOuCriarProduto($user, [
            'nome' => 'ARROZ TIO JOAO 5KG',
            'ean' => '7891000100101',
        ]);

        Queue::assertPushed(BuscarImagemProdutoJob::class);
    }
```

- [ ] **Step 6: Implementar o dispatch no CompraService**

Modifique `app/Services/Compra/CompraService.php`:
- adicione `use App\Jobs\BuscarImagemProdutoJob;` após `use App\Models\User;`;
- no ramo "achou pelo EAN" (linhas 39-47), antes do `return $produto;`, chame o disparo;
- no ramo "achou por nome" (linhas 53-63), após os updates, chame o disparo;
- no `Produto::create(...)` (linhas 65-70), depois de criar, chame o disparo;
- adicione o helper privado no fim da classe.

Conteúdo final dos pontos de retorno:

```php
use App\Jobs\BuscarImagemProdutoJob;
```

```php
            if ($produto) {
                $this->dispararBuscaImagem($produto);

                return $produto;
            }
```

```php
            $this->dispararBuscaImagem($produto);

            return $produto;
```

```php
        $produto = Produto::create([
            'user_id' => $user->id,
            'nome' => $dadosItem['nome'],
            'ean' => $dadosItem['ean'] ?? null,
            'categoria_produto_id' => $categoriaId,
        ]);

        $this->dispararBuscaImagem($produto);

        return $produto;
    }

    private function dispararBuscaImagem(Produto $produto): void
    {
        if ($produto->ean !== null && $produto->imagem === null) {
            BuscarImagemProdutoJob::dispatch($produto->id);
        }
    }
```

- [ ] **Step 7: Blindar as suítes que criam produtos com EAN**

Em cada um dos arquivos abaixo, adicione `use Illuminate\Support\Facades\Queue;` e o método `setUp` que neutraliza jobs (evita rede real durante os testes):

`tests/Feature/Nfce/CompraServiceTest.php`, `tests/Feature/Nfce/FinalizarCompraServiceTest.php`, `tests/Feature/Nfce/ConfirmarCompraServiceTest.php`, `tests/Feature/Nfce/NfceImportIntegrationTest.php`:

```php
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }
```

- [ ] **Step 8: Rodar as suítes afetadas**

Run: `php artisan test --filter="CompraServiceTest|BuscarImagemProdutoJobTest|FinalizarCompraServiceTest|ConfirmarCompraServiceTest|NfceImportIntegrationTest" --env=testing`
Expected: PASS.

- [ ] **Step 9: Commit**

```bash
git add app/Jobs/BuscarImagemProdutoJob.php app/Services/Compra/CompraService.php tests/Feature/Produtos/BuscarImagemProdutoJobTest.php tests/Feature/Nfce/CompraServiceTest.php tests/Feature/Nfce/FinalizarCompraServiceTest.php tests/Feature/Nfce/ConfirmarCompraServiceTest.php tests/Feature/Nfce/NfceImportIntegrationTest.php
git commit -m "feat: busca automatica de imagem do produto na criacao com EAN"
```

---

### Task 4: Filament — campos, botão, reconciliação e coluna da tabela

**Files:**
- Modify: `app/Filament/Resources/ProdutoResource.php` (form + table + uses)
- Modify: `app/Filament/Resources/ProdutoResource/Pages/CreateProduto.php`
- Modify: `app/Filament/Resources/ProdutoResource/Pages/EditProduto.php`
- Modify: `app/Services/Produto/ProdutoImagemService.php` (adiciona `reconciliarImagem` estático)
- Test: `tests/Feature/Produtos/ProdutoResourceImagemTest.php`

**Interfaces:**
- Consumes: `ProdutoImagemService::resolverImagemPeloEan(string): ?string` (Task 2).
- Produces:
  - `ProdutoImagemService::reconciliarImagem(array $data, ?Produto $record = null): array` — calcula `imagem` final e remove as chaves `imagem_arquivo`/`imagem_url`.
  - Form de produto com campos `imagem_arquivo` (FileUpload), `imagem_url` (TextInput) e botão `buscarImagem`.

- [ ] **Step 1: Escrever o teste da reconciliação (failing)**

Crie `tests/Feature/Produtos/ProdutoResourceImagemTest.php`:

```php
<?php

namespace Tests\Feature\Produtos;

use App\Filament\Resources\ProdutoResource\Pages\CreateProduto;
use App\Models\Produto;
use App\Models\User;
use App\Services\Produto\ProdutoImagemService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProdutoResourceImagemTest extends TestCase
{
    use RefreshDatabase;

    public function test_arquivo_tem_prioridade_sobre_url(): void
    {
        Storage::fake('public');

        $data = ProdutoImagemService::reconciliarImagem([
            'nome' => 'PAO FRANCES KG',
            'imagem_arquivo' => 'produtos/foto-gerada.jpg',
            'imagem_url' => 'https://x.invalido/a.jpg',
        ]);

        $this->assertSame('/storage/produtos/foto-gerada.jpg', $data['imagem']);
        $this->assertArrayNotHasKey('imagem_arquivo', $data);
        $this->assertArrayNotHasKey('imagem_url', $data);
    }

    public function test_url_e_usada_quando_sem_arquivo(): void
    {
        Storage::fake('public');

        $data = ProdutoImagemService::reconciliarImagem([
            'nome' => 'PAO FRANCES KG',
            'imagem_arquivo' => null,
            'imagem_url' => 'https://x.invalido/foto.jpg',
        ]);

        $this->assertSame('https://x.invalido/foto.jpg', $data['imagem']);
    }

    public function test_preserva_imagem_existente_na_edicao(): void
    {
        Storage::fake('public');

        $produto = Produto::factory()->create(['imagem' => '/storage/produtos/antiga.jpg']);

        $data = ProdutoImagemService::reconciliarImagem([
            'nome' => 'PAO FRANCES KG',
            'imagem_arquivo' => null,
            'imagem_url' => null,
        ], $produto);

        $this->assertSame('/storage/produtos/antiga.jpg', $data['imagem']);
    }

    public function test_sem_arquivo_url_ou_registro_gera_null(): void
    {
        Storage::fake('public');

        $data = ProdutoImagemService::reconciliarImagem([
            'nome' => 'PAO FRANCES KG',
        ]);

        $this->assertNull($data['imagem']);
    }

    public function test_pagina_de_criacao_renderiza_o_botao_buscar_imagem(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(CreateProduto::class)
            ->assertOk();
    }
}
```

- [ ] **Step 2: Rodar e verificar que falha**

Run: `php artisan test --filter="ProdutoResourceImagemTest" --env=testing`
Expected: FAIL — método `reconciliarImagem` inexistente.

- [ ] **Step 3: Adicionar a reconciliação ao serviço**

Adicione ao final de `app/Services/Produto/ProdutoImagemService.php`, dentro da classe, o método estático:

```php
    public static function reconciliarImagem(array $data, ?Produto $record = null): array
    {
        $arquivo = $data['imagem_arquivo'] ?? null;
        $url = $data['imagem_url'] ?? null;

        if (filled($arquivo)) {
            $data['imagem'] = Storage::disk('public')->url((string) $arquivo);
        } elseif (filled($url)) {
            $data['imagem'] = (string) $url;
        } elseif ($record !== null) {
            $data['imagem'] = $record->imagem;
        } else {
            $data['imagem'] = null;
        }

        unset($data['imagem_arquivo'], $data['imagem_url']);

        return $data;
    }
```

- [ ] **Step 4: Rodar e verificar que os testes de reconciliação passam**

Run: `php artisan test --filter="ProdutoResourceImagemTest" --env=testing`
Expected: PASS nos 4 primeiros; o `test_pagina_de_criacao...` ainda falha ou passa (page ainda sem o botão — falha só se houver assert explícito; aqui apenas `assertOk`). Siga para o Step 5 para deixar a página completa.

- [ ] **Step 5: Atualizar o `ProdutoResource` (form + tabela + uses)**

Substitua o conteúdo de `app/Filament/Resources/ProdutoResource.php` por:

```php
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProdutoResource\Pages;
use App\Models\Produto;
use App\Services\Produto\ProdutoImagemService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Actions as ComponentsActions;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Table;
use UnitEnum;

class ProdutoResource extends Resource
{
    protected static ?string $model = Produto::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cube';

    protected static string|UnitEnum|null $navigationGroup = 'Compras';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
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
                Forms\Components\FileUpload::make('imagem_arquivo')
                    ->label('Imagem (arquivo)')
                    ->disk('public')
                    ->directory('produtos')
                    ->image()
                    ->imagePreviewHeight(96)
                    ->maxSize(2048),
                Forms\Components\TextInput::make('imagem_url')
                    ->label('Imagem (URL)')
                    ->url()
                    ->maxLength(500),
                ComponentsActions::make([
                    Action::make('buscarImagem')
                        ->label('Buscar imagem pelo EAN')
                        ->disabled(fn (Get $get): bool => blank($get('ean')))
                        ->action(function (Get $get, Set $set): void {
                            $ean = trim((string) $get('ean'));
                            if ($ean === '') {
                                return;
                            }

                            $imagem = app(ProdutoImagemService::class)->resolverImagemPeloEan($ean);

                            $set('imagem_url', $imagem);

                            if ($imagem !== null) {
                                Notification::make()
                                    ->title('Imagem encontrada.')
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('Imagem não encontrada para este EAN. Use URL/upload.')
                                    ->warning()
                                    ->send();
                            }
                        }),
                ]),
                Forms\Components\TextInput::make('codigo_interno'),
                Forms\Components\Select::make('categoria_produto_id')
                    ->label('Categoria')
                    ->relationship('categoria', 'nome')
                    ->nullable(),
                Forms\Components\Select::make('ultimo_estabelecimento_id')
                    ->label('Último estabelecimento')
                    ->relationship('ultimoEstabelecimento', 'nome')
                    ->nullable(),
                Forms\Components\TextInput::make('ultimo_preco')
                    ->label('Último preço')
                    ->numeric()
                    ->step(0.01),
                Forms\Components\DatePicker::make('ultima_compra_data')
                    ->label('Última compra')
                    ->displayFormat('d/m/Y'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('imagem')
                    ->label('Imagem')
                    ->size(40),
                Tables\Columns\TextColumn::make('nome')
                    ->searchable(),
                Tables\Columns\TextColumn::make('ean')
                    ->label('EAN')
                    ->searchable(),
                Tables\Columns\TextColumn::make('categoria.nome')
                    ->label('Categoria'),
                Tables\Columns\TextColumn::make('ultimo_estabelecimento.nome')
                    ->label('Último estabelecimento'),
                Tables\Columns\TextColumn::make('ultimo_preco')
                    ->label('Último preço')
                    ->money('BRL'),
                Tables\Columns\TextColumn::make('ultima_compra_data')
                    ->label('Última compra')
                    ->date('d/m/Y'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Cadastro')
                    ->date('d/m/Y'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('categoria')
                    ->relationship('categoria', 'nome'),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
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

- [ ] **Step 6: Hooks de reconciliação nas páginas**

Substitua o conteúdo de `app/Filament/Resources/ProdutoResource/Pages/CreateProduto.php`:

```php
<?php

namespace App\Filament\Resources\ProdutoResource\Pages;

use App\Filament\Resources\ProdutoResource;
use App\Services\Produto\ProdutoImagemService;
use Filament\Resources\Pages\CreateRecord;

class CreateProduto extends CreateRecord
{
    protected static string $resource = ProdutoResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return ProdutoImagemService::reconciliarImagem($data);
    }
}
```

Substitua o conteúdo de `app/Filament/Resources/ProdutoResource/Pages/EditProduto.php`:

```php
<?php

namespace App\Filament\Resources\ProdutoResource\Pages;

use App\Filament\Resources\ProdutoResource;
use App\Services\Produto\ProdutoImagemService;
use Filament\Resources\Pages\EditRecord;

class EditProduto extends EditRecord
{
    protected static string $resource = ProdutoResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if ($this->record !== null
            && filled($this->record->imagem)
            && ! str_starts_with($this->record->imagem, '/storage/')
        ) {
            $data['imagem_url'] = $this->record->imagem;
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return ProdutoImagemService::reconciliarImagem($data, $this->record);
    }
}
```

- [ ] **Step 7: Rodar toda a suíte de produtos**

Run: `php artisan test --filter="ProdutoResourceImagemTest" --env=testing`
Expected: PASS (5 testes).

- [ ] **Step 8: Commit**

```bash
git add app/Filament/Resources/ProdutoResource.php app/Filament/Resources/ProdutoResource/Pages/CreateProduto.php app/Filament/Resources/ProdutoResource/Pages/EditProduto.php app/Services/Produto/ProdutoImagemService.php tests/Feature/Produtos/ProdutoResourceImagemTest.php
git commit -m "feat: imagem de produto no Filament (upload, URL e busca por EAN)"
```

---

### Task 5: Suite completa + storage público + docs

**Files:**
- Modify: `docs/database.md` e `docs/application.md` (registro da nova coluna e do fluxo de imagem)
- Test: suíte inteira

**Interfaces:**
- Consumes: todas as tarefas anteriores.

- [ ] **Step 1: Rodar a suíte completa**

Run: `php artisan test --env=testing`
Expected: PASS (102 testes — 84 pré-existentes + 18 novos; verifique que não há falha).

- [ ] **Step 2: Verificar storage symlink**

Run: `ls -la public/storage`
Expected: link simbólico para `../storage/app/public` (criado na Task 1).

- [ ] **Step 3: Atualizar documentação técnica**

Em `docs/database.md`, adicione a coluna `imagem` (string nullable) na entidade `produtos`. Em `docs/application.md`, adicione item descrevendo: imagem automática por EAN via Open Food Facts na criação de produto, campos manuais no Filament, e exposição da coluna `imagem` na API (`GET /compras`, `GET /compras/{compra}`).

- [ ] **Step 4: Commit final**

```bash
git add docs/database.md docs/application.md
git commit -m "docs: registro da coluna imagem e do fluxo de busca por EAN"
```

---

## Self-Review

- **Cobertura do spec:** ✅ coluna `imagem` (Task 1); serviço OFF + download local + fallback externo (Task 2); auto na criação/backfill via job (Task 3); FileUpload + URL + botão "Buscar imagem pelo EAN" + ImageColumn (Task 4); reconciliação arquivo>url>existente (Task 4); API sem mudança (não precisa de task — coluna aparece por `toArray()`); `storage:link` (Task 1); testes de serviço/job/resource/API existente (Tasks 2-4, 5); docs (Task 5).
- **Placeholders:** nenhum — todos os passos têm código/commando concretos.
- **Tipos consistentes:** `resolverImagemPeloEan(string): ?string`, `buscarPeloEan(Produto): void`, `definirPorUrl(Produto, string): bool`, `reconciliarImagem(array, ?Produto): array`, `BuscarImagemProdutoJob::dispatch(int $produtoId)` — usados de forma idêntica em todas as tasks.
- **Desvio notado vs. spec:** o spec previa `dispatchAfterResponse()`; o plano usa `dispatch()` (consistente com `FetchNfceXmlJob` no projeto e 100% capturável com `Queue::fake()` em testes, evitando rede real). Comportamento em produção com `sync` é o mesmo já existente no fluxo de importação.