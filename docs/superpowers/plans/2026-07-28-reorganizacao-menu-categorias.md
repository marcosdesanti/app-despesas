# Reorganização do Menu e Categorias de Produto — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Reorganize Filament navigation into Financeiro/Compras/Configurações groups, add sistema/ativo flags to CategoriaProduto, create NFC-e import page, and rename financial categories to Plano de Contas.

**Architecture:** Migration for new columns → Model boot events → Seeder → Resource updates → Navigation group reorg → New Filament page for NFC-e import. All changes follow existing Filament 4 patterns.

**Tech Stack:** Laravel 11, Filament 4, PHP 8.2

## Global Constraints

- **Filament 5+.** `Schema` no lugar de `Form` em method signatures. Actions em `Filament\Actions\*`. `$navigationGroup` usa `string|UnitEnum|null` com `use UnitEnum`. `$navigationIcon` usa `string|BackedEnum|null` com `use BackedEnum`. `$navigationSort` é `?int`. `$view` em páginas não é estática.
- Every resource's `$navigationGroup` must use type `string|UnitEnum|null` with `use UnitEnum;` import
- Every resource's `$navigationIcon` must use type `string|BackedEnum|null` with `use BackedEnum;` import
- `$navigationSort` type is `?int`
- All changes must pass existing test suite (58 tests, 144 assertions)
- Deleting a `sistema=true` CategoriaProduto must be blocked at model level

---

### Task 1: Migration for sistema/ativo columns

- [ ] **Create migration for categorias_produto**

```bash
php artisan make:migration add_sistema_ativo_to_categorias_produto_table --table=categorias_produto
```

Write to created file:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categorias_produto', function (Blueprint $table) {
            $table->boolean('sistema')->default(false)->after('cor');
            $table->boolean('ativo')->default(true)->after('sistema');
        });
    }

    public function down(): void
    {
        Schema::table('categorias_produto', function (Blueprint $table) {
            $table->dropColumn(['sistema', 'ativo']);
        });
    }
};
```

- [ ] **Run migration + tests**

```bash
php artisan migrate --env=testing && php artisan test --env=testing
```

Expected: All 58 tests pass.

- [ ] **Commit**

```bash
git add -A && git commit -m "feat: add sistema and ativo columns to categorias_produto"
```

---

### Task 2: Update CategoriaProduto model

- [ ] **Read current model**

```bash
cat app/Models/CategoriaProduto.php
```

- [ ] **Update with sistema/ativo fillable, boot delete protection, and scope**

Model contents after changes:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategoriaProduto extends Model
{
    use HasFactory;

    protected $table = 'categorias_produto';

    protected $fillable = [
        'user_id',
        'nome',
        'icone',
        'cor',
        'sistema',
        'ativo',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function produtos(): HasMany
    {
        return $this->hasMany(Produto::class, 'categoria_produto_id');
    }

    public function scopeAtivo(Builder $query): Builder
    {
        return $query->where('ativo', true);
    }

    protected static function booted(): void
    {
        static::deleting(function (self $categoria) {
            if ($categoria->sistema) {
                return false;
            }
        });
    }
}
```

- [ ] **Run tests**

```bash
php artisan test --env=testing
```

- [ ] **Commit**

```bash
git add -A && git commit -m "feat: add sistema delete protection and ativo scope to CategoriaProduto"
```

---

### Task 3: Create CategoriaProdutoSeeder

- [ ] **Create seeder**

Write `database/seeders/CategoriaProdutoSeeder.php`:

```php
<?php

namespace Database\Seeders;

use App\Models\CategoriaProduto;
use App\Models\User;
use Illuminate\Database\Seeder;

class CategoriaProdutoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::first();

        if (! $admin) {
            return;
        }

        CategoriaProduto::create([
            'user_id' => $admin->id,
            'nome' => 'Geral',
            'icone' => 'heroicon-o-cube',
            'cor' => '#6B7280',
            'sistema' => true,
            'ativo' => true,
        ]);

        $categorias = [
            ['nome' => 'Alimentos', 'icone' => 'heroicon-o-shopping-bag', 'cor' => '#EF4444'],
            ['nome' => 'Bebidas', 'icone' => 'heroicon-o-beaker', 'cor' => '#3B82F6'],
            ['nome' => 'Limpeza', 'icone' => 'heroicon-o-sparkles', 'cor' => '#10B981'],
            ['nome' => 'Higiene Pessoal', 'icone' => 'heroicon-o-user', 'cor' => '#8B5CF6'],
            ['nome' => 'Hortifrúti', 'icone' => 'heroicon-o-leaf', 'cor' => '#22C55E'],
            ['nome' => 'Carnes', 'icone' => 'heroicon-o-no-symbol', 'cor' => '#DC2626'],
            ['nome' => 'Laticínios', 'icone' => 'heroicon-o-cube', 'cor' => '#F59E0B'],
            ['nome' => 'Padaria', 'icone' => 'heroicon-o-cube', 'cor' => '#D97706'],
            ['nome' => 'Bazar', 'icone' => 'heroicon-o-cube', 'cor' => '#6366F1'],
            ['nome' => 'Congelados', 'icone' => 'heroicon-o-snowflake', 'cor' => '#06B6D4'],
        ];

        foreach ($categorias as $categoria) {
            CategoriaProduto::create([
                'user_id' => $admin->id,
                'sistema' => false,
                'ativo' => true,
                ...$categoria,
            ]);
        }
    }
}
```

- [ ] **Add to DatabaseSeeder**

Edit `database/seeders/DatabaseSeeder.php` — add inside `run()` after `$this->call(BandeiraSeeder::class);`:

```php
        $this->call(CategoriaProdutoSeeder::class);
```

- [ ] **Run seeder + tests**

```bash
php artisan db:seed --env=testing && php artisan test --env=testing
```

- [ ] **Commit**

```bash
git add -A && git commit -m "feat: seed default CategoriaProduto records (Geral + 10 categorias)"
```

---

### Task 4: Update CategoriaProdutoResource

- [ ] **Read current resource**

```bash
cat app/Filament/Resources/CategoriaProdutoResource.php
```

- [ ] **Update imports, properties, form, table, and actions**

Changes to make:

**Imports — add:**
```php
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use UnitEnum;
```

**Remove: `use Filament\Tables;`** (or keep if still used elsewhere)

**Properties:**
```php
protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';
protected static string|UnitEnum|null $navigationGroup = 'Compras';
protected static ?int $navigationSort = 4;
```

**Form — add after the ColorPicker field:**
```php
Forms\Components\Toggle::make('ativo')
    ->label('Ativo')
    ->default(true),
```

**Table — add after cor column:**
```php
Tables\Columns\IconColumn::make('ativo')
    ->label('Ativo')
    ->boolean(),
```

**Actions — replace existing:**
```php
->actions([
    EditAction::make(),
    DeleteAction::make()
        ->hidden(fn (CategoriaProduto $record): bool => $record->sistema),
])
->bulkActions([
    BulkActionGroup::make([
        DeleteBulkAction::make()
            ->hidden(fn (): bool => true), // bulk delete hidden for safety
    ]),
])
```

Or simpler: just remove the bulk actions entirely.

- [ ] **Run tests**

```bash
php artisan test --env=testing
```

- [ ] **Commit**

```bash
git add -A && git commit -m "feat: update CategoriaProdutoResource with ativo field and Compras menu group"
```

---

### Task 5: Rename Categorias to Plano de Contas

- [ ] **Add label methods + navigation group to CategoriaResource**

Add inside `app/Filament/Resources/Categorias/CategoriaResource.php`:

```php
public static function getModelLabel(): string
{
    return 'Plano de Conta';
}

public static function getPluralModelLabel(): string
{
    return 'Planos de Conta';
}

protected static ?string $navigationLabel = 'Plano de Contas';
```

Add navigation properties:
```php
protected static string|UnitEnum|null $navigationGroup = 'Financeiro';
protected static ?int $navigationSort = 0;
```

Add import `use UnitEnum;` to the file.

- [ ] **Run tests**

```bash
php artisan test --env=testing
```

- [ ] **Commit**

```bash
git add -A && git commit -m "feat: rename Categorias resource label to Plano de Contas"
```

---

### Task 6: Reorganize navigation groups (all resources)

- [ ] **Add navigation groups to AdminPanelProvider**

Add after `->login()` in `app/Providers/Filament/AdminPanelProvider.php`:

```php
->navigationGroups([
    'Financeiro',
    'Compras',
    'Configurações',
])
```

- [ ] **Update all Financeiro resources**

Add to each:

```php
use UnitEnum;
protected static string|UnitEnum|null $navigationGroup = 'Financeiro';
protected static ?int $navigationSort = <N>;
```

| Resource | File | Sort |
|---|---|---|
| CategoriaResource | `Categorias/CategoriaResource.php` | 0 |
| TransacaoResource | `Transacaos/TransacaoResource.php` | 1 |
| ContaResource | `Contas/ContaResource.php` | 2 |
| CartaoCreditoResource | `CartaoCreditos/CartaoCreditoResource.php` | 3 |
| FaturaResource | `Faturas/FaturaResource.php` | 4 |
| ParcelaResource | `Parcelas/ParcelaResource.php` | 5 |
| OrcamentoResource | `Orcamentos/OrcamentoResource.php` | 6 |
| LimiteMensalResource | `LimiteMensals/LimiteMensalResource.php` | 7 |
| AlertaResource | `Alertas/AlertaResource.php` | 8 |

- [ ] **Update all Compras resources**

| Resource | File | Sort |
|---|---|---|
| CompraResource | `CompraResource.php` | 1 |
| EstabelecimentoResource | `EstabelecimentoResource.php` | 2 |
| ProdutoResource | `ProdutoResource.php` | 3 |
| CategoriaProdutoResource | `CategoriaProdutoResource.php` | 4 |
| RegraCategorizacaoResource | `RegraCategorizacaoResource.php` | 5 |

- [ ] **Update Configurações resources**

| Resource | File | Sort |
|---|---|---|
| TipoCategoriaResource | `TiposCategoria/TipoCategoriaResource.php` | 0 |
| TipoContaResource | `TiposConta/TipoContaResource.php` | 1 |
| UserResource | `Users/UserResource.php` | 2 |

`TipoCategoriaResource` and `TipoContaResource` already have `$navigationGroup = 'Configurações'` — just add sort.

- [ ] **Run tests**

```bash
php artisan test --env=testing
```

- [ ] **Commit**

```bash
git add -A && git commit -m "feat: reorganize navigation into Financeiro, Compras, Configuracoes groups"
```

---

### Task 7: Add hint text to RegraCategorizacao

- [ ] **Update RegraCategorizacaoResource**

Add at the top of the form schema:

```php
Forms\Components\Section::make('Como funciona')
    ->description('Ao importar uma NFC-e, o sistema compara automaticamente o nome de cada item com estas palavras-chave para classificar o produto na categoria correspondente.')
    ->compact(),
```

Add navigation properties:

```php
use UnitEnum;
protected static string|UnitEnum|null $navigationGroup = 'Compras';
protected static ?int $navigationSort = 5;
```

- [ ] **Run tests**

```bash
php artisan test --env=testing
```

- [ ] **Commit**

```bash
git add -A && git commit -m "feat: add helper text to RegraCategorizacao form"
```

---

### Task 8: Create NFC-e import Filament page

- [ ] **Create the page class**

Write `app/Filament/Pages/ImportarNfce.php`:

```php
<?php

namespace App\Filament\Pages;

use App\Jobs\FetchNfceXmlJob;
use App\Models\NfcePreview;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Str;
use UnitEnum;

class ImportarNfce extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-document-arrow-up';

    protected static ?string $title = 'Importar NFC-e';

    protected static ?string $slug = 'importar-nfce';

    protected static string $view = 'filament.pages.importar-nfce';

    public ?string $url = '';

    public ?NfcePreview $preview = null;

    public string $status = 'form';

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('url')
                    ->label('Link da NFC-e')
                    ->placeholder('https://www.sefaz.rs.gov.br/NFCE/NFCE-COM.aspx?p=432...')
                    ->required()
                    ->helperText('Cole o link completo da nota fiscal eletrônica (NFC-e)'),
            ]);
    }

    public function submit(): void
    {
        $data = $this->form->getState();
        $chave = $this->extrairChave($data['url']);

        if (! $chave || strlen($chave) !== 44) {
            Notification::make()
                ->title('URL inválida')
                ->body('Não foi possível extrair uma chave de 44 dígitos da URL informada.')
                ->danger()
                ->send();
            return;
        }

        $this->preview = NfcePreview::create([
            'user_id' => auth()->id(),
            'chave_acesso' => $chave,
            'token' => (string) Str::uuid(),
            'status' => 'pending',
            'data_expiracao' => now()->addHour(),
        ]);

        FetchNfceXmlJob::dispatch($this->preview);

        $this->status = 'loading';
    }

    public function verificarPreview(): void
    {
        $this->preview->refresh();

        if ($this->preview->status === 'ready') {
            $this->status = 'preview';
        } elseif ($this->preview->status === 'error') {
            $this->status = 'error';
        }
    }

    public function confirmar(): void
    {
        $service = app(\App\Services\Nfce\ConfirmarCompraService::class);
        $compra = $service->confirmar($this->preview, auth()->user());

        Notification::make()
            ->title('Compra importada com sucesso!')
            ->success()
            ->send();

        $this->redirect(\App\Filament\Resources\CompraResource::getUrl('edit', ['record' => $compra]));
    }

    protected function extrairChave(string $url): ?string
    {
        $parsed = parse_url($url);
        parse_str($parsed['query'] ?? '', $query);
        $p = $query['p'] ?? $url;
        return preg_replace('/\D/', '', $p);
    }

    use UnitEnum;

    protected static string|UnitEnum|null $navigationGroup = 'Compras';
    protected static ?int $navigationSort = 0;
}
```

- [ ] **Create the Blade view**

Write `resources/views/filament/pages/importar-nfce.blade.php`:

```blade
<x-filament-panels::page>
    <x-filament-panels::form wire:submit="submit">
        {{ $this->form }}

        <x-filament::button type="submit" wire:loading.attr="disabled">
            Importar
        </x-filament::button>
    </x-filament-panels::form>

    @if ($status === 'loading')
        <div class="mt-6">
            <p class="text-sm text-gray-500">Buscando dados da NFC-e...</p>
            <x-filament::button wire:click="verificarPreview" class="mt-4" color="gray">
                Verificar status
            </x-filament::button>
        </div>
    @endif

    @if ($status === 'preview' && $preview)
        <div class="mt-6 space-y-4">
            <h2 class="text-lg font-semibold">Prévia da compra</h2>

            <x-filament::section>
                <x-slot name="heading">Estabelecimento</x-slot>
                <dl class="grid grid-cols-2 gap-2">
                    <dt class="text-sm text-gray-500">Nome:</dt>
                    <dd class="text-sm">{{ $preview->estabelecimento_json['nome'] ?? '-' }}</dd>
                    <dt class="text-sm text-gray-500">CNPJ:</dt>
                    <dd class="text-sm">{{ $preview->estabelecimento_json['cnpj'] ?? '-' }}</dd>
                </dl>
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">Itens ({{ count($preview->itens_json ?? []) }})</x-slot>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b">
                            <th class="text-left py-1">Produto</th>
                            <th class="text-right py-1">Qtd</th>
                            <th class="text-right py-1">Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($preview->itens_json ?? [] as $item)
                            <tr class="border-b">
                                <td class="py-1">{{ $item['nome'] }}</td>
                                <td class="text-right py-1">{{ $item['quantidade'] }}</td>
                                <td class="text-right py-1">R$ {{ number_format($item['valor_total'], 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="font-semibold">
                            <td class="py-1">Total</td>
                            <td></td>
                            <td class="text-right py-1">R$ {{ number_format($preview->valor_total, 2, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </x-filament::section>

            <x-filament::button wire:click="confirmar" color="success">
                Confirmar e importar
            </x-filament::button>
        </div>
    @endif

    @if ($status === 'error')
        <div class="mt-6">
            <x-filament::notification>
                {{ $preview->error_message ?? 'Erro ao processar a NFC-e. Verifique a URL e tente novamente.' }}
            </x-filament::notification>
            <x-filament::button wire:click="$set('status', 'form')" class="mt-4" color="gray">
                Tentar novamente
            </x-filament::button>
        </div>
    @endif
</x-filament-panels::page>
```

- [ ] **Register the page in the panel**

Add to `app/Providers/Filament/AdminPanelProvider.php`, in the `$pages` array inside `panel()`:

```php
->pages([
    \App\Filament\Pages\ImportarNfce::class,
])
```

Place after `->login()` and before `->discoverResources(...)`.

- [ ] **Run tests**

```bash
php artisan test --env=testing
```

- [ ] **Commit**

```bash
git add -A && git commit -m "feat: create NFC-e import page for URL-based fiscal note import"
```

---

### Verification

- [ ] **Run full test suite**

```bash
php artisan test --env=testing
```

Expected: All 58 tests pass (no new tests added, no regressions).

- [ ] **Verify navigation groups** (manual — open `/admin` in browser and check sidebar shows Financeiro, Compras, Configurações)

- [ ] **Final commit**

```bash
git add -A && git commit -m "chore: final adjustments after navigation reorganization"
```
