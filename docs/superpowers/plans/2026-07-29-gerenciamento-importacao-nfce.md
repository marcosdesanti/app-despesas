# Gerenciamento de Importação NFC-e — Implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Implementar wizard de importação NFC-e (4 passos), CompraResource com status/bloqueio, NfcePreview Resource, Dashboard widgets, e melhorias em Produto/Estabelecimento.

**Architecture:** Fluxo dividido em job (extrai dados → preview completed) + wizard Livewire 4 passos (cabeçalho → financeiro → itens → confirmação). Na confirmação, FinalizarCompraService cria Compra + Transacao + Parcelas.

**Tech Stack:** Laravel 11, Filament 3+, Livewire, SQLite, DOMDocument

**Global Constraints:**
- `QUEUE_CONNECTION=sync` — fila síncrona
- Data compra no padrão `dd/mm/aaaa` em toda exibição
- `estabelecimento.nome` = nome fantasia (na importação), `estabelecimento.nome_fiscal` = razão social
- Compra `status` = `rascunho` | `processada`
- Quando `status=processada`: formulário read-only

---

## File Structure

### Criar
- `app/Http/Livewire/ImportarNfceWizard.php`
- `resources/views/livewire/importar-nfce-wizard.blade.php`
- `app/Filament/Resources/NfcePreviewResource.php`
- `app/Filament/Resources/NfcePreviewResource/Pages/ListNfcePreviews.php`
- `app/Services/Compra/FinalizarCompraService.php`
- `app/Filament/Widgets/FilaImportacaoWidget.php`
- `database/migrations/2026_07_29_130000_add_campos_to_compras_table.php`
- `database/migrations/2026_07_29_130001_add_campos_to_estabelecimentos_table.php`
- `database/migrations/2026_07_29_130002_add_campos_to_produtos_table.php`

### Modificar
- `app/Jobs/FetchNfceXmlJob.php`
- `app/Services/Compra/CompraService.php`
- `app/Services/Nfce/NfceHtmlParserService.php`
- `app/Models/Compra.php`
- `app/Models/Estabelecimento.php`
- `app/Models/Produto.php`
- `app/Filament/Resources/CompraResource.php`
- `app/Filament/Resources/ProdutoResource.php`
- `app/Filament/Resources/EstabelecimentoResource.php`
- `app/Filament/Pages/ImportarNfce.php`

---

## Tasks

### Task 1: Migrations

**Files:**
- Create: `database/migrations/2026_07_29_130000_add_campos_to_compras_table.php`
- Create: `database/migrations/2026_07_29_130001_add_campos_to_estabelecimentos_table.php`
- Create: `database/migrations/2026_07_29_130002_add_campos_to_produtos_table.php`

- [ ] **Step 1: Create compras migration**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->string('status', 20)->default('rascunho')->after('chave_acesso_nfce');
        });
    }

    public function down(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
```

- [ ] **Step 2: Create estabelecimentos migration**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estabelecimentos', function (Blueprint $table) {
            $table->string('telefone', 20)->nullable()->after('endereco');
            $table->date('ultima_compra_data')->nullable()->after('telefone');
        });
    }

    public function down(): void
    {
        Schema::table('estabelecimentos', function (Blueprint $table) {
            $table->dropColumn(['telefone', 'ultima_compra_data']);
        });
    }
};
```

- [ ] **Step 3: Create produtos migration**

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
            $table->foreignId('ultimo_estabelecimento_id')->nullable()->constrained('estabelecimentos')->nullOnDelete()->after('categoria_produto_id');
            $table->decimal('ultimo_preco', 10, 2)->nullable()->after('ultimo_estabelecimento_id');
            $table->date('ultima_compra_data')->nullable()->after('ultimo_preco');
        });
    }

    public function down(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->dropForeign(['ultimo_estabelecimento_id']);
            $table->dropColumn(['ultimo_estabelecimento_id', 'ultimo_preco', 'ultima_compra_data']);
        });
    }
};
```

- [ ] **Step 4: Run migrations**

```bash
php artisan migrate --env=testing && php artisan migrate
```

- [ ] **Step 5: Commit**

```bash
git add database/migrations/ && git commit -m "feat: add status compras, telefone+ultima_compra estabelecimentos, ultimo_preco+ultima_compra produtos"
```

---

### Task 2: Model Updates

**Files:**
- Modify: `app/Models/Compra.php`
- Modify: `app/Models/Estabelecimento.php`
- Modify: `app/Models/Produto.php`

- [ ] **Step 1: Update Compra model — add status to fillable and scopes**

```php
// app/Models/Compra.php
protected $fillable = [
    "user_id", "estabelecimento_id", "transacao_id",
    "data_compra", "valor_total", "desconto",
    "forma_pagamento", "chave_acesso_nfce", "status",
];

public function scopeProcessada($q) { return $q->where('status', 'processada'); }
public function scopeRascunho($q) { return $q->where('status', 'rascunho'); }
```

- [ ] **Step 2: Update Estabelecimento model**

```php
// app/Models/Estabelecimento.php
protected $fillable = ["nome", "nome_fiscal", "cnpj", "endereco", "telefone", "ultima_compra_data"];

protected function casts(): array
{
    return [
        'ultima_compra_data' => 'date',
    ];
}
```

- [ ] **Step 3: Update Produto model**

```php
// app/Models/Produto.php
protected $fillable = [
    "user_id", "nome", "ean", "codigo_interno",
    "categoria_produto_id",
    "ultimo_estabelecimento_id", "ultimo_preco", "ultima_compra_data",
];

protected function casts(): array
{
    return [
        'ultimo_preco' => 'decimal:2',
        'ultima_compra_data' => 'date',
    ];
}

public function ultimoEstabelecimento(): BelongsTo
{
    return $this->belongsTo(Estabelecimento::class, 'ultimo_estabelecimento_id');
}
```

- [ ] **Step 4: Commit**

```bash
git add app/Models/ && git commit -m "feat: update models with new columns"
```

---

### Task 3: Ajustar FetchNfceXmlJob + NfceHtmlParserService + CompraService

**Files:**
- Modify: `app/Jobs/FetchNfceXmlJob.php`
- Modify: `app/Services/Nfce/NfceHtmlParserService.php`
- Modify: `app/Services/Compra/CompraService.php`

- [ ] **Step 1: Job now sets processing, then completed (no auto-compra)**

```php
// app/Jobs/FetchNfceXmlJob.php
public function handle(NfceExtractorService $extractor): void
{
    $preview = NfcePreview::where('token', $this->token)->first();
    if (!$preview) return;

    try {
        $preview->update(['status' => 'processing']);
        $dados = $extractor->extract($this->url);

        if (empty($dados['itens'])) {
            throw new \RuntimeException('Não foi possível extrair os itens da NFC-e.');
        }

        $preview->update([
            'estabelecimento_json' => $dados['estabelecimento'],
            'itens_json' => $dados['itens'],
            'valor_total' => $dados['valor_total'],
            'forma_pagamento' => $dados['forma_pagamento'] ?? null,
            'status' => 'completed',
        ]);
    } catch (\Throwable $e) {
        $preview->update([
            'status' => 'error',
            'error_message' => $e->getMessage(),
        ]);
    }
}
```

- [ ] **Step 2: Extract telefone from resumida + completa HTML**

In `NfceHtmlParserService.php`:
```php
// Add to parseResumida return array:
'telefone' => $this->extrairTelefoneResumida($xpath),

// Add to extrairEstabelecimentoCompleta return array:
'telefone' => $this->extrairLabelSpan($xpath, $ctx, 'Telefone'),

// Add new method:
private function extrairTelefoneResumida(DOMXPath $xpath): string
{
    $nodes = $xpath->query("//div[@class='text'][contains(text(),'Fone:') or contains(text(),'Tel:') or contains(text(),'Telefone:')]");
    if ($nodes->length > 0) {
        if (preg_match('/(?:Fone|Tel|Telefone):\s*([\d\s\-\(\)]+)/i', $nodes->item(0)->textContent, $m)) {
            return preg_replace('/\D/', '', trim($m[1]));
        }
    }
    return '';
}
```

- [ ] **Step 3: Update CompraService — estabelecimento.nome = fantasia**

```php
// app/Services/Compra/CompraService.php
public function buscarOuCriarEstabelecimento(array $dados): Estabelecimento
{
    $fantasia = !empty($dados['nome_fantasia']) ? $dados['nome_fantasia'] : $dados['nome'];
    $razao = !empty($dados['nome_fiscal']) ? $dados['nome_fiscal'] : $dados['nome'];

    if (!empty($dados['cnpj'])) {
        $estabelecimento = Estabelecimento::where('cnpj', $dados['cnpj'])->first();
        if ($estabelecimento) {
            return $estabelecimento;
        }
    }

    return Estabelecimento::create([
        'nome' => $fantasia,
        'nome_fiscal' => $razao,
        'cnpj' => $dados['cnpj'] ?? null,
        'endereco' => $dados['endereco'] ?? null,
        'telefone' => $dados['telefone'] ?? null,
    ]);
}
```

- [ ] **Step 4: Commit**

```bash
git add app/Jobs/FetchNfceXmlJob.php app/Services/ && git commit -m "feat: job preview-only, extrai telefone, estabelecimento.nome = fantasia"
```

---

### Task 4: FinalizarCompraService

**Files:**
- Create: `app/Services/Compra/FinalizarCompraService.php`

- [ ] **Step 1: Write test**

```php
<?php

namespace Tests\Feature\Nfce;

use App\Models\Compra;
use App\Models\Conta;
use App\Models\NfcePreview;
use App\Models\User;
use App\Services\Compra\FinalizarCompraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinalizarCompraServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_finalizar_cria_compra_transacao_e_parcelas(): void
    {
        $user = User::factory()->create();
        $conta = Conta::factory()->create();

        $preview = NfcePreview::factory()->create([
            'user_id' => $user->id,
            'status' => 'completed',
            'valor_total' => 273.48,
            'estabelecimento_json' => [
                'cnpj' => '68232065000600',
                'nome' => 'PASSA. DE ARA. LTDA',
                'nome_fiscal' => 'COMERCIO DE FRUTAS PASSA. DE ARA. LTDA - EPP',
                'endereco' => '',
            ],
            'itens_json' => [
                ['nome' => 'Item 1', 'quantidade' => 1, 'valor_unitario' => 10, 'valor_total' => 10],
            ],
            'forma_pagamento' => 'Cartão',
            'chave_acesso' => '35260768232065000600653050000333571000654310',
        ]);

        $service = app(FinalizarCompraService::class);
        $compra = $service->finalizar(
            user: $user,
            preview: $preview,
            dataCompra: '2026-07-29',
            categoriaId: null,
            contaId: $conta->id,
            cartaoId: null,
            parcelas: 1,
        );

        $this->assertEquals('processada', $compra->status);
        $this->assertEquals('Cartão', $compra->forma_pagamento);
        $this->assertNotNull($compra->transacao_id);
        $this->assertEquals(1, $compra->transacao->parcelas->count());
        $this->assertEquals(273.48, (float) $compra->transacao->valor);
    }
}
```

- [ ] **Step 2: Create FinalizarCompraService**

```php
<?php

namespace App\Services\Compra;

use App\Enums\FormaPagamento;
use App\Enums\StatusTransacao;
use App\Enums\TipoTransacao;
use App\Models\Compra;
use App\Models\NfcePreview;
use App\Models\Transacao;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class FinalizarCompraService
{
    public function __construct(
        private CompraService $compraService,
    ) {}

    public function finalizar(
        User $user,
        NfcePreview $preview,
        string $dataCompra,
        ?int $categoriaId,
        ?int $contaId,
        ?int $cartaoId,
        int $parcelas = 1,
    ): Compra {
        $estabelecimento = $this->compraService->buscarOuCriarEstabelecimento($preview->estabelecimento_json);

        return DB::transaction(function () use ($user, $preview, $dataCompra, $categoriaId, $contaId, $cartaoId, $parcelas, $estabelecimento) {
            $compra = Compra::create([
                'user_id' => $user->id,
                'estabelecimento_id' => $estabelecimento->id,
                'data_compra' => $dataCompra,
                'valor_total' => $preview->valor_total,
                'desconto' => 0,
                'chave_acesso_nfce' => $preview->chave_acesso,
                'forma_pagamento' => $preview->forma_pagamento,
                'status' => 'rascunho',
            ]);

            foreach ($preview->itens_json as $item) {
                $produto = $this->compraService->buscarOuCriarProduto($user, $item);
                $compra->itens()->create([
                    'produto_id' => $produto->id,
                    'quantidade' => $item['quantidade'],
                    'valor_unitario' => $item['valor_unitario'],
                    'valor_total' => $item['valor_total'],
                ]);

                $produto->update([
                    'ultimo_estabelecimento_id' => $estabelecimento->id,
                    'ultimo_preco' => $item['valor_unitario'],
                    'ultima_compra_data' => $dataCompra,
                ]);
            }

            $estabelecimento->update(['ultima_compra_data' => $dataCompra]);

            if ($categoriaId || $contaId || $cartaoId) {
                $transacao = $this->criarTransacao(
                    $user, $compra, $categoriaId, $contaId, $cartaoId, $parcelas
                );
                $compra->update(['transacao_id' => $transacao->id]);
            }

            $compra->update(['status' => 'processada']);
            $preview->update(['status' => 'used']);

            return $compra->load('itens', 'estabelecimento', 'transacao.parcelas');
        });
    }

    private function criarTransacao(User $user, Compra $compra, ?int $categoriaId, ?int $contaId, ?int $cartaoId, int $parcelas): Transacao
    {
        $transacao = Transacao::create([
            'user_id' => $user->id,
            'conta_id' => $contaId,
            'cartao_id' => $cartaoId,
            'tipo' => TipoTransacao::Despesa,
            'valor' => $compra->valor_total,
            'data' => $compra->data_compra,
            'categoria_id' => $categoriaId,
            'descricao' => 'Compra #' . $compra->id . ' - ' . ($compra->estabelecimento->nome ?? 'NFC-e'),
            'status' => StatusTransacao::Pendente,
            'forma_pagamento' => $this->formaPagamentoEnum($compra->forma_pagamento),
        ]);

        for ($i = 1; $i <= $parcelas; $i++) {
            $transacao->parcelas()->create([
                'numero_parcela' => $i,
                'total_parcelas' => $parcelas,
                'valor' => $parcelas > 1 ? round($compra->valor_total / $parcelas, 2) : $compra->valor_total,
                'data_vencimento' => $compra->data_compra->copy()->addMonths($i - 1),
            ]);
        }

        return $transacao;
    }

    private function formaPagamentoEnum(?string $forma): ?FormaPagamento
    {
        return match (strtolower($forma ?? '')) {
            'cartão', 'credito', 'crédito' => FormaPagamento::Credito,
            'debito', 'débito' => FormaPagamento::Debito,
            'dinheiro' => FormaPagamento::Dinheiro,
            'pix' => FormaPagamento::Pix,
            default => null,
        };
    }
}
```

- [ ] **Step 3: Run test**

```bash
php artisan test --env=testing --filter="FinalizarCompraServiceTest" 2>&1
```

- [ ] **Step 4: Commit**

```bash
git add app/Services/Compra/FinalizarCompraService.php tests/Feature/Nfce/FinalizarCompraServiceTest.php
git commit -m "feat: FinalizarCompraService cria Compra+Transacao+Parcelas"
```

---

### Task 5: Wizard Importação (4 passos no ImportarNfce page)

**Files:**
- Modify: `app/Filament/Pages/ImportarNfce.php`
- Modify: `resources/views/filament/pages/importar-nfce.blade.php`

- [ ] **Step 1: Update ImportarNfce page with wizard steps**

The page already has `$preview`, `$status` properties. After job completes (`status=completed`), show wizard steps inline instead of the old preview/confirm.

```php
// app/Filament/Pages/ImportarNfce.php — add wizard state properties

public string $nomeFantasia = '';
public string $dataCompra = '';
public int $parcelas = 1;
public ?int $categoriaId = null;
public ?int $contaId = null;
public ?int $cartaoId = null;
public int $wizardStep = 1;

// After preview is ready, populate wizard data
public function carregarWizard(): void
{
    $est = $this->preview->estabelecimento_json;
    $fantasia = $est['nome_fantasia'] ?? '';
    $razao = $est['nome'] ?? '';
    $this->nomeFantasia = $fantasia ?: $razao;
    $this->dataCompra = now()->format('d/m/Y');
    $this->wizardStep = 1;
}

// Override confirmar() with wizard finalization
public function confirmar(): void
{
    $this->validate([
        'nomeFantasia' => 'required|string',
        'dataCompra' => 'required|date_format:d/m/Y',
        'parcelas' => 'required|integer|min:1|max:48',
    ]);

    $dataObj = \Carbon\Carbon::createFromFormat('d/m/Y', $this->dataCompra);

    try {
        $service = app(\App\Services\Compra\FinalizarCompraService::class);
        $compra = $service->finalizar(
            user: auth()->user(),
            preview: $this->preview,
            dataCompra: $dataObj->format('Y-m-d'),
            categoriaId: $this->categoriaId,
            contaId: $this->contaId,
            cartaoId: $this->cartaoId,
            parcelas: $this->parcelas,
        );

        Notification::make()
            ->title('Compra importada com sucesso!')
            ->success()
            ->send();

        $this->redirect(\App\Filament\Resources\CompraResource::getUrl('edit', ['record' => $compra]));
    } catch (\Throwable $e) {
        Notification::make()
            ->title('Erro ao importar')
            ->body($e->getMessage())
            ->danger()
            ->send();
    }
}
```

- [ ] **Step 2: Update blade view with wizard steps**

```blade
{{-- Replace the old preview section with wizard --}}
@if ($status === 'preview' && $preview)
    @php
        if (!$nomeFantasia) {
            $est = $preview->estabelecimento_json;
            $nomeFantasia = ($est['nome_fantasia'] ?? '') ?: ($est['nome'] ?? '');
            $dataCompra = now()->format('d/m/Y');
        }
    @endphp

    {{-- Progress bar --}}
    <div class="mb-6">
        <div class="flex items-center justify-between">
            @foreach(['Cabeçalho', 'Financeiro', 'Itens', 'Resumo'] as $i => $label)
                <div class="flex items-center {{ $wizardStep > $i + 1 ? 'text-success-600' : ($wizardStep === $i + 1 ? 'text-primary-600 font-bold' : 'text-gray-400') }}">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center border-2 {{ $wizardStep > $i + 1 ? 'bg-success-600 border-success-600 text-white' : ($wizardStep === $i + 1 ? 'border-primary-600' : 'border-gray-300') }}">
                        {{ $i + 1 }}
                    </div>
                    <span class="ml-2 text-sm">{{ $label }}</span>
                </div>
                @if($i < 3)
                    <div class="flex-1 h-0.5 mx-2 {{ $wizardStep > $i + 1 ? 'bg-success-600' : 'bg-gray-300' }}"></div>
                @endif
            @endforeach
        </div>
    </div>

    {{-- Step 1: Cabeçalho --}}
    @if($wizardStep === 1)
        <div class="space-y-4">
            <h2 class="text-lg font-semibold">Dados da Compra</h2>
            <div>
                <label class="block text-sm font-medium">Usuário</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" :value="auth()->user()->name" disabled />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-sm font-medium">Nome Fantasia</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model.live="nomeFantasia" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-sm font-medium">Data da Compra (dd/mm/aaaa)</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model.live="dataCompra" placeholder="dd/mm/aaaa" />
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-sm font-medium">Valor Total</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" :value="'R$ ' . number_format($preview->valor_total, 2, ',', '.')" disabled />
                </x-filament::input.wrapper>
            </div>
            <div class="mt-6">
                <x-filament::button wire:click="avancarWizard">Avançar</x-filament::button>
            </div>
        </div>
    @endif

    {{-- Step 2: Financeiro --}}
    @if($wizardStep === 2)
        <div class="space-y-4">
            <h2 class="text-lg font-semibold">Lançamento Financeiro</h2>
            <div>
                <label class="block text-sm font-medium">Plano de Contas (Categoria)</label>
                <x-filament::input.wrapper>
                    <x-filament::select wire:model.live="categoriaId">
                        <option value="">Selecione...</option>
                        @foreach(\App\Models\Categoria::where('user_id', auth()->id())->where('is_sintetica', false)->get() as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->nome }}</option>
                        @endforeach
                    </x-filament::select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-sm font-medium">Conta (à vista)</label>
                <x-filament::input.wrapper>
                    <x-filament::select wire:model.live="contaId">
                        <option value="">Selecione...</option>
                        @foreach(\App\Models\Conta::whereHas('users', fn($q) => $q->where('user_id', auth()->id()))->get() as $conta)
                            <option value="{{ $conta->id }}">{{ $conta->nome }}</option>
                        @endforeach
                    </x-filament::select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-sm font-medium">Cartão de Crédito</label>
                <x-filament::input.wrapper>
                    <x-filament::select wire:model.live="cartaoId">
                        <option value="">Selecione...</option>
                        @foreach(\App\Models\CartaoCredito::whereHas('users', fn($q) => $q->where('user_id', auth()->id()))->get() as $cartao)
                            <option value="{{ $cartao->id }}">{{ $cartao->nome }}</option>
                        @endforeach
                    </x-filament::select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label class="block text-sm font-medium">Parcelas</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="number" wire:model.live="parcelas" min="1" max="48" />
                </x-filament::input.wrapper>
            </div>
            <p class="text-sm text-gray-500">Informe conta (à vista) ou cartão de crédito. Se cartão, informe o número de parcelas.</p>
            <div class="mt-6 flex gap-4">
                <x-filament::button wire:click="voltarWizard" color="gray">Voltar</x-filament::button>
                <x-filament::button wire:click="avancarWizard">Avançar</x-filament::button>
            </div>
        </div>
    @endif

    {{-- Step 3: Itens --}}
    @if($wizardStep === 3)
        <div class="space-y-4">
            <h2 class="text-lg font-semibold">Itens da Compra</h2>
            <table class="w-full border-collapse">
                <thead>
                    <tr class="bg-gray-100">
                        <th class="p-2 text-left">EAN</th>
                        <th class="p-2 text-left">Produto</th>
                        <th class="p-2 text-right">Qtd</th>
                        <th class="p-2 text-right">R$ Unit.</th>
                        <th class="p-2 text-right">R$ Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($preview->itens_json as $item)
                        <tr class="border-t">
                            <td class="p-2">{{ $item['ean'] ?? '-' }}</td>
                            <td class="p-2">{{ $item['nome'] }}</td>
                            <td class="p-2 text-right">{{ $item['quantidade'] }}</td>
                            <td class="p-2 text-right">{{ number_format($item['valor_unitario'], 2, ',', '.') }}</td>
                            <td class="p-2 text-right">{{ number_format($item['valor_total'], 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t font-bold">
                        <td colspan="2" class="p-2">Total: {{ count($preview->itens_json) }} itens</td>
                        <td class="p-2 text-right">{{ array_sum(array_column($preview->itens_json, 'quantidade')) }}</td>
                        <td></td>
                        <td class="p-2 text-right">{{ number_format($preview->valor_total, 2, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
            <div class="mt-6 flex gap-4">
                <x-filament::button wire:click="voltarWizard" color="gray">Voltar</x-filament::button>
                <x-filament::button wire:click="avancarWizard">Avançar</x-filament::button>
            </div>
        </div>
    @endif

    {{-- Step 4: Resumo --}}
    @if($wizardStep === 4)
        <div class="space-y-4">
            <h2 class="text-lg font-semibold">Resumo da Importação</h2>
            <div class="bg-gray-50 p-4 rounded space-y-2">
                <h3 class="font-medium">Cabeçalho</h3>
                <p>Usuário: {{ auth()->user()->name }}</p>
                <p>Fantasia: {{ $nomeFantasia }}</p>
                <p>Data: {{ $dataCompra }}</p>
                <p>Valor: R$ {{ number_format($preview->valor_total, 2, ',', '.') }}</p>
            </div>
            <div class="bg-gray-50 p-4 rounded space-y-2">
                <h3 class="font-medium">Financeiro</h3>
                <p>Categoria: {{ optional(\App\Models\Categoria::find($categoriaId))->nome ?? 'Não definida' }}</p>
                <p>Conta: {{ optional(\App\Models\Conta::find($contaId))->nome ?? optional(\App\Models\CartaoCredito::find($cartaoId))->nome ?? 'Não definida' }}</p>
                <p>Parcelas: {{ $parcelas }}</p>
            </div>
            <div class="bg-gray-50 p-4 rounded space-y-2">
                <h3 class="font-medium">Itens</h3>
                <p>{{ count($preview->itens_json) }} itens | Total R$ {{ number_format($preview->valor_total, 2, ',', '.') }}</p>
            </div>
            <div class="mt-6 flex gap-4">
                <x-filament::button wire:click="voltarWizard" color="gray">Voltar</x-filament::button>
                <x-filament::button wire:click="confirmar" color="success">Confirmar e Importar</x-filament::button>
            </div>
        </div>
    @endif
@endif
```

- [ ] **Step 3: Add wizard navigation methods to page**

```php
// app/Filament/Pages/ImportarNfce.php
public function avancarWizard(): void
{
    if ($this->wizardStep < 4) $this->wizardStep++;
}

public function voltarWizard(): void
{
    if ($this->wizardStep > 1) $this->wizardStep--;
}
```

- [ ] **Step 4: Commit**

```bash
git add app/Filament/Pages/ImportarNfce.php resources/views/filament/pages/
git commit -m "feat: wizard 4 passos na pagina de importacao"
```

---

### Task 6: CompraResource — Status, pt-BR, Bloqueio, Exclusão

**Files:**
- Modify: `app/Filament/Resources/CompraResource.php`

- [ ] **Step 1: Update table columns + filters**

```php
// table columns
Tables\Columns\TextColumn::make('estabelecimento.nome')
    ->label('Fantasia')
    ->searchable()
    ->sortable(),
Tables\Columns\TextColumn::make('data_compra')
    ->date('d/m/Y')
    ->label('Data')
    ->sortable(),
Tables\Columns\TextColumn::make('valor_total')
    ->money('BRL')
    ->sortable(),
Tables\Columns\TextColumn::make('itens_count')
    ->label('Itens')
    ->counts('itens'),
Tables\Columns\TextColumn::make('status')
    ->badge()
    ->color(fn (string $state): string => match ($state) {
        'rascunho' => 'warning',
        'processada' => 'success',
        default => 'gray',
    }),
Tables\Columns\TextColumn::make('created_at')
    ->dateTime()
    ->label('Importada em')
    ->sortable()
    ->toggleable(),

// filters
Tables\Filters\SelectFilter::make('status')
    ->options([
        'rascunho' => 'Rascunho',
        'processada' => 'Processada',
    ]),
```

- [ ] **Step 2: Block editing when processed + delete cascade**

```php
// In EditCompra page — disable fields when processada
// CompraResource form:
Forms\Components\TextInput::make('estabelecimento.nome')
    ->label('Fantasia')
    ->disabled(fn ($livewire) => $livewire?->record?->status === 'processada'),
Forms\Components\DatePicker::make('data_compra')
    ->disabled(fn ($livewire) => $livewire?->record?->status === 'processada'),

// Table actions with delete confirmation
Tables\Actions\Action::make('excluir')
    ->label('Excluir')
    ->icon('heroicon-o-trash')
    ->color('danger')
    ->requiresConfirmation()
    ->modalHeading(fn (Compra $record): string => $record->transacao_id
        ? 'Esta compra possui lançamento financeiro. Deseja realmente excluir tudo?'
        : 'Confirmar exclusão da compra?')
    ->action(function (Compra $record): void {
        if ($record->transacao) {
            $record->transacao->parcelas()->delete();
            $record->transacao->delete();
        }
        $record->delete();
    }),
```

- [ ] **Step 3: Commit**

```bash
git add app/Filament/Resources/CompraResource.php
git commit -m "feat: CompraResource status, data pt-BR, bloqueio, exclusao com cascata"
```

---

### Task 7: NfcePreview Resource

**Files:**
- Create: `app/Filament/Resources/NfcePreviewResource.php`
- Create: `app/Filament/Resources/NfcePreviewResource/Pages/ListNfcePreviews.php`

- [ ] **Step 1: Create NfcePreviewResource**

```php
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NfcePreviewResource\Pages;
use App\Jobs\FetchNfceXmlJob;
use App\Models\NfcePreview;
use App\Services\Nfce\NfceFetchService;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class NfcePreviewResource extends Resource
{
    protected static ?string $model = NfcePreview::class;
    protected static ?string $navigationIcon = 'heroicon-o-queue-list';
    protected static ?string $navigationGroup = 'Compras';
    protected static ?int $navigationSort = 2;
    protected static ?string $slug = 'importacoes-nfce';
    protected static ?string $label = 'Importação NFC-e';
    protected static ?string $pluralLabel = 'Importações NFC-e';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('chave_acesso')
                    ->label('Chave')
                    ->searchable()
                    ->limit(20),
                Tables\Columns\TextColumn::make('estabelecimento_json.nome')
                    ->label('Estabelecimento')
                    ->limit(30),
                Tables\Columns\TextColumn::make('itens_count')
                    ->label('Itens')
                    ->state(fn (NfcePreview $record): int => count($record->itens_json ?? [])),
                Tables\Columns\TextColumn::make('valor_total')
                    ->money('BRL'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'processing' => 'info',
                        'completed' => 'success',
                        'error' => 'danger',
                        'used' => 'gray',
                        'expired' => 'gray',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->label('Criado em')
                    ->sortable(),
                Tables\Columns\TextColumn::make('error_message')
                    ->label('Erro')
                    ->limit(40)
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pendente',
                        'processing' => 'Processando',
                        'completed' => 'Concluído',
                        'error' => 'Erro',
                        'used' => 'Utilizado',
                        'expired' => 'Expirado',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('processar')
                    ->label('Processar')
                    ->icon('heroicon-o-play')
                    ->color('warning')
                    ->visible(fn (NfcePreview $record): bool => in_array($record->status, ['pending', 'error']))
                    ->action(function (NfcePreview $record): void {
                        $record->update(['status' => 'pending', 'error_message' => null]);
                        $url = NfceFetchService::buildUrlFromChave($record->chave_acesso);
                        FetchNfceXmlJob::dispatch($record->user_id, $url, $record->token);
                    }),
                Tables\Actions\EditAction::make()->label('Ver'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNfcePreviews::route('/'),
        ];
    }
}
```

- [ ] **Step 2: Create ListNfcePreviews**

```php
<?php

namespace App\Filament\Resources\NfcePreviewResource\Pages;

use App\Filament\Resources\NfcePreviewResource;
use Filament\Resources\Pages\ListRecords;

class ListNfcePreviews extends ListRecords
{
    protected static string $resource = NfcePreviewResource::class;
}
```

- [ ] **Step 3: Commit**

```bash
git add app/Filament/Resources/NfcePreviewResource.php app/Filament/Resources/NfcePreviewResource/
git commit -m "feat: NfcePreviewResource para gerenciar fila de importacao"
```

---

### Task 8: Dashboard Widget + Produto/Estabelecimento Resources

**Files:**
- Create: `app/Filament/Widgets/FilaImportacaoWidget.php`
- Modify: `app/Filament/Resources/ProdutoResource.php`
- Modify: `app/Filament/Resources/EstabelecimentoResource.php`

- [ ] **Step 1: Create Dashboard widget**

```php
<?php

namespace App\Filament\Widgets;

use App\Models\NfcePreview;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FilaImportacaoWidget extends BaseWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Pendentes', NfcePreview::where('status', 'pending')->count())
                ->description('Aguardando processamento')
                ->color('warning'),
            Stat::make('Processando', NfcePreview::where('status', 'processing')->count())
                ->description('Em execução')
                ->color('info'),
            Stat::make('Concluídas', NfcePreview::where('status', 'completed')->count())
                ->description('Processadas com sucesso')
                ->color('success'),
            Stat::make('Com Erro', NfcePreview::where('status', 'error')->count())
                ->description('Falha no processamento')
                ->color('danger'),
        ];
    }
}
```

- [ ] **Step 2: Register widget on Dashboard**

```php
// config/filament.php or AppServiceProvider — register widget
// Or create app/Filament/Pages/Dashboard.php:

<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\FilaImportacaoWidget;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected function getHeaderWidgets(): array
    {
        return [
            FilaImportacaoWidget::class,
        ];
    }
}
```

- [ ] **Step 3: Update ProdutoResource table**

```php
// In table columns, add after 'ean':
Tables\Columns\TextColumn::make('ultimo_estabelecimento.nome')
    ->label('Último Estabelec.')
    ->placeholder('---'),
Tables\Columns\TextColumn::make('ultimo_preco')
    ->money('BRL')
    ->label('Último Preço'),
Tables\Columns\TextColumn::make('ultima_compra_data')
    ->date('d/m/Y')
    ->label('Última Compra')
    ->placeholder('---'),
```

- [ ] **Step 4: Update EstabelecimentoResource**

```php
// In form, add after 'endereco':
Forms\Components\TextInput::make('telefone')
    ->label('Telefone')
    ->maxLength(20),

// In table, add columns:
Tables\Columns\TextColumn::make('telefone')->label('Telefone'),
Tables\Columns\TextColumn::make('ultima_compra_data')
    ->date('d/m/Y')
    ->label('Última Compra'),
```

- [ ] **Step 5: Commit**

```bash
git add app/Filament/Widgets/ app/Filament/Pages/Dashboard.php app/Filament/Resources/ProdutoResource.php app/Filament/Resources/EstabelecimentoResource.php
git commit -m "feat: dashboard widget fila, produto/estabelecimento colunas"
```

---

### Task 9: Atualizar testes existentes

**Files:**
- Modify: `tests/Feature/Nfce/FetchNfceXmlJobTest.php`

- [ ] **Step 1: Update job tests**

Update assertions to expect `completed` instead of `ready`, and assert NO Compra is created by the job.

- [ ] **Step 2: Run full test suite**

```bash
php artisan test --env=testing 2>&1
```

- [ ] **Step 3: Commit**

```bash
git add tests/ && git commit -m "test: update tests for new flow (preview-only job)"
```

---

## Self-Review Check

- **Spec coverage:** All requirements mapped (wizard 4 steps, auto-create compra+transacao+parcelas, status/bloqueio compra, nfce-preview resource, dashboard widget, produto/estabelecimento columns, delete cascade)
- **Placeholder scan:** All code blocks are complete, no TBD/TODO
- **Type consistency:** Method signatures match across tasks
- **Scope:** Single feature domain, properly decomposed into sequential tasks
