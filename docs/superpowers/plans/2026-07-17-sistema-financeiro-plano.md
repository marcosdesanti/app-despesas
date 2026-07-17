# Sistema Financeiro Pessoal — Plano de Implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Implementar sistema completo de gestão financeira pessoal com cálculo de saldo disponível + limite pessoal, cartão de crédito, projeção financeira e dashboard inteligente.

**Architecture:** Laravel 13 + FilamentPHP 5.7 + PostgreSQL + API REST (Sanctum). Services para regras de negócio, Actions para operações específicas, DTOs para dados, Enums para tipos fixos.

**Tech Stack:** Laravel 13, FilamentPHP 5.7, PostgreSQL 15+, Laravel Sanctum, PHP 8.3+

## Global Constraints

- Laravel 13.x obrigatório (mínimo PHP 8.3)
- FilamentPHP v5.7+
- PostgreSQL como banco de dados
- API RESTful com Laravel Sanctum
- Services para regras de negócio, Actions para operações pontuais
- Cobertura de testes para serviços core (SaldoDisponivelService, LimitePessoalService)
- Seguir PSR-12 e boas práticas Laravel
- Commits frequentes e atômicos

---

## File Structure

```
app/despesas/
├── app/
│   ├── Actions/
│   │   └── Transacao/
│   │       ├── CriarTransacaoAction.php
│   │       └── SimularImpactoAction.php
│   ├── DTOs/
│   │   ├── SaldoDisponivelDTO.php
│   │   ├── LimitePessoalDTO.php
│   │   └── DashboardDTO.php
│   ├── Enums/
│   │   ├── TipoAlerta.php
│   │   ├── TipoCategoria.php
│   │   ├── TipoTransacao.php
│   │   └── StatusTransacao.php
│   ├── Http/
│   │   ├── Controllers/Api/
│   │   │   ├── AlertaController.php
│   │   │   ├── CategoriaController.php
│   │   │   ├── DashboardController.php
│   │   │   ├── FaturaController.php
│   │   │   ├── LimitePessoalController.php
│   │   │   ├── ProjecaoController.php
│   │   │   ├── SaldoDisponivelController.php
│   │   │   └── TransacaoController.php
│   │   ├── Requests/
│   │   │   ├── SimularTransacaoRequest.php
│   │   │   ├── StoreLimiteMensalRequest.php
│   │   │   └── StoreTransacaoRequest.php
│   │   └── Resources/
│   │       └── TransacaoResource.php
│   ├── Models/
│   │   ├── Alerta.php
│   │   ├── CartaoCredito.php
│   │   ├── Categoria.php
│   │   ├── Conta.php
│   │   ├── LimiteCategoria.php
│   │   ├── LimiteMensal.php
│   │   ├── Orcamento.php
│   │   ├── Parcela.php
│   │   ├── Transacao.php
│   │   └── User.php
│   ├── Observers/
│   │   └── TransacaoObserver.php
│   └── Services/
│       ├── AlertaService.php
│       ├── DashboardService.php
│       ├── FaturaService.php
│       ├── LimitePessoalService.php
│       ├── ProjecaoService.php
│       └── SaldoDisponivelService.php
├── database/
│   ├── factories/
│   │   ├── CartaoCreditoFactory.php
│   │   ├── CategoriaFactory.php
│   │   ├── ContaFactory.php
│   │   ├── LimiteMensalFactory.php
│   │   ├── ParcelaFactory.php
│   │   └── TransacaoFactory.php
│   ├── migrations/
│   │   ├── 0001_01_01_000001_create_contas_table.php
│   │   ├── 0001_01_01_000002_create_cartoes_credito_table.php
│   │   ├── 0001_01_01_000003_create_categorias_table.php
│   │   ├── 0001_01_01_000004_create_transacoes_table.php
│   │   ├── 0001_01_01_000005_create_parcelas_table.php
│   │   ├── 0001_01_01_000006_create_limites_mensais_table.php
│   │   ├── 0001_01_01_000007_create_limites_categoria_table.php
│   │   ├── 0001_01_01_000008_create_orcamentos_table.php
│   │   └── 0001_01_01_000009_create_alertas_table.php
│   └── seeders/
│       ├── CategoriaSeeder.php
│       └── DatabaseSeeder.php
├── routes/
│   └── api.php
├── app/
│   └── Filament/
│       └── Resources/
│           ├── AlertaResource.php
│           ├── CartaoCreditoResource.php
│           ├── CategoriaResource.php
│           ├── ContaResource.php
│           ├── LimiteMensalResource.php
│           ├── OrcamentoResource.php
│           ├── ParcelaResource.php
│           ├── TransacaoResource.php
│           └── UserResource.php
└── tests/
    ├── Feature/
    │   ├── AlertaServiceTest.php
    │   ├── DashboardServiceTest.php
    │   ├── FaturaServiceTest.php
    │   ├── LimitePessoalServiceTest.php
    │   ├── ProjecaoServiceTest.php
    │   ├── SaldoDisponivelServiceTest.php
    │   └── TransacaoTest.php
    └── Unit/
        └── Actions/
            └── CriarTransacaoActionTest.php
```

---

### Task 1: Scaffold Laravel 13 + Filament 5.7

**Files:**
- Create: `app-despesas/` (Laravel project root)

**Interfaces:**
- Consumes: nothing
- Produces: Laravel project with Filament installed and database configured

- [ ] **Step 1: Create Laravel project**

```bash
cd /var/www
composer create-project laravel/laravel app-despesas --prefer-dist
```

- [ ] **Step 2: Configure PostgreSQL in `.env`**

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=app_despesas
DB_USERNAME=postgres
DB_PASSWORD=secret
```

- [ ] **Step 3: Configure Sanctum**

```bash
cd /var/www/app-despesas
php artisan install:api
```

- [ ] **Step 4: Install Filament 5.7**

```bash
composer require filament/filament:"^5.7" -W
php artisan filament:install --panels
```

- [ ] **Step 5: Verify installation runs**

```bash
php artisan --version
php artisan filament:version
```

Expected output: shows Laravel 13.x and Filament 5.7.x

- [ ] **Step 6: Create the database and run initial migration**

```bash
php artisan db:create 2>/dev/null || true
php artisan migrate:fresh
```

Expected: all default Laravel tables created

- [ ] **Step 7: Commit**

```bash
git init
git add .
git commit -m "chore: scaffold Laravel 13 + Filament 5.7 + Sanctum"
```

---

### Task 2: Enums

**Files:**
- Create: `app/Enums/TipoTransacao.php`
- Create: `app/Enums/StatusTransacao.php`
- Create: `app/Enums/TipoCategoria.php`
- Create: `app/Enums/TipoAlerta.php`

**Interfaces:**
- Consumes: nothing
- Produces: `TipoTransacao`, `StatusTransacao`, `TipoCategoria`, `TipoAlerta` enums

- [ ] **Step 1: Create `TipoTransacao.php`**

```php
<?php

namespace App\Enums;

enum TipoTransacao: string
{
    case Receita = 'receita';
    case Despesa = 'despesa';
}
```

- [ ] **Step 2: Create `StatusTransacao.php`**

```php
<?php

namespace App\Enums;

enum StatusTransacao: string
{
    case Pendente = 'pendente';
    case Pago = 'pago';
}
```

- [ ] **Step 3: Create `TipoCategoria.php`**

```php
<?php

namespace App\Enums;

enum TipoCategoria: string
{
    case Receita = 'receita';
    case Despesa = 'despesa';
}
```

- [ ] **Step 4: Create `TipoAlerta.php`**

```php
<?php

namespace App\Enums;

enum TipoAlerta: string
{
    case LimiteProximo = 'limite_proximo';
    case SaldoNegativo = 'saldo_negativo';
    case FaturaElevada = 'fatura_elevada';
    case OrcamentoEstourado = 'orcamento_estourado';
    case CategoriaExcessiva = 'categoria_excessiva';
}
```

- [ ] **Step 5: Commit**

```bash
git add app/Enums/
git commit -m "feat: add enums for transacao, categoria, and alerta types"
```

---

### Task 3: Database Migrations

**Files:**
- Create: `database/migrations/0001_01_01_000001_create_contas_table.php`
- Create: `database/migrations/0001_01_01_000002_create_cartoes_credito_table.php`
- Create: `database/migrations/0001_01_01_000003_create_categorias_table.php`
- Create: `database/migrations/0001_01_01_000004_create_transacoes_table.php`
- Create: `database/migrations/0001_01_01_000005_create_parcelas_table.php`
- Create: `database/migrations/0001_01_01_000006_create_limites_mensais_table.php`
- Create: `database/migrations/0001_01_01_000007_create_limites_categoria_table.php`
- Create: `database/migrations/0001_01_01_000008_create_orcamentos_table.php`
- Create: `database/migrations/0001_01_01_000009_create_alertas_table.php`

**Interfaces:**
- Consumes: Enums from Task 2
- Produces: database tables

- [ ] **Step 1: Create contas migration**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nome');
            $table->decimal('saldo_atual', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contas');
    }
};
```

- [ ] **Step 2: Create cartoes_credito migration**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cartoes_credito', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nome');
            $table->decimal('limite', 12, 2);
            $table->integer('dia_fechamento');
            $table->integer('dia_vencimento');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cartoes_credito');
    }
};
```

- [ ] **Step 3: Create categorias migration**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nome');
            $table->string('tipo'); // receita | despesa
            $table->string('icone')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categorias');
    }
};
```

- [ ] **Step 4: Create transacoes migration**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('conta_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('cartao_id')->nullable()->constrained('cartoes_credito')->nullOnDelete();
            $table->string('tipo'); // receita | despesa
            $table->decimal('valor', 12, 2);
            $table->date('data');
            $table->foreignId('categoria_id')->nullable()->constrained()->nullOnDelete();
            $table->string('descricao')->nullable();
            $table->string('status')->default('pago'); // pendente | pago
            $table->boolean('recorrente')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transacoes');
    }
};
```

- [ ] **Step 5: Create parcelas migration**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parcelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transacao_id')->constrained()->cascadeOnDelete();
            $table->integer('numero_parcela');
            $table->integer('total_parcelas');
            $table->decimal('valor', 12, 2);
            $table->date('data_vencimento');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parcelas');
    }
};
```

- [ ] **Step 6: Create limites_mensais migration**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('limites_mensais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('mes_referencia', 7); // YYYY-MM
            $table->decimal('valor_global', 12, 2);
            $table->string('status')->default('ativo'); // ativo | inativo
            $table->timestamps();
            $table->unique(['user_id', 'mes_referencia']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('limites_mensais');
    }
};
```

- [ ] **Step 7: Create limites_categoria migration**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('limites_categoria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('limite_mensal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('categoria_id')->constrained()->cascadeOnDelete();
            $table->decimal('valor_limite', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('limites_categoria');
    }
};
```

- [ ] **Step 8: Create orcamentos migration**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orcamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('categoria_id')->constrained()->cascadeOnDelete();
            $table->decimal('valor_limite', 12, 2);
            $table->string('mes_referencia', 7);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orcamentos');
    }
};
```

- [ ] **Step 9: Create alertas migration**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alertas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('tipo'); // limite_proximo | saldo_negativo | fatura_elevada | orcamento_estourado | categoria_excessiva
            $table->boolean('ativo')->default(true);
            $table->json('config')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alertas');
    }
};
```

- [ ] **Step 10: Run migrations**

```bash
php artisan migrate:fresh
```

Expected: all tables created successfully

- [ ] **Step 11: Commit**

```bash
git add database/migrations/
git commit -m "feat: add database migrations for all entities"
```

---

### Task 4: Models with Relationships

**Files:**
- Create: `app/Models/Conta.php`
- Create: `app/Models/CartaoCredito.php`
- Create: `app/Models/Categoria.php`
- Create: `app/Models/Transacao.php`
- Create: `app/Models/Parcela.php`
- Create: `app/Models/LimiteMensal.php`
- Create: `app/Models/LimiteCategoria.php`
- Create: `app/Models/Orcamento.php`
- Create: `app/Models/Alerta.php`
- Modify: `app/Models/User.php`

**Interfaces:**
- Consumes: database tables from Task 3
- Produces: Eloquent models with relationships used by all Services

- [ ] **Step 1: Create `Conta.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conta extends Model
{
    protected $fillable = ['user_id', 'nome', 'saldo_atual'];

    protected function casts(): array
    {
        return [
            'saldo_atual' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transacoes(): HasMany
    {
        return $this->hasMany(Transacao::class, 'conta_id');
    }
}
```

- [ ] **Step 2: Create `CartaoCredito.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CartaoCredito extends Model
{
    protected $table = 'cartoes_credito';

    protected $fillable = ['user_id', 'nome', 'limite', 'dia_fechamento', 'dia_vencimento'];

    protected function casts(): array
    {
        return [
            'limite' => 'decimal:2',
            'dia_fechamento' => 'integer',
            'dia_vencimento' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transacoes(): HasMany
    {
        return $this->hasMany(Transacao::class, 'cartao_id');
    }
}
```

- [ ] **Step 3: Create `Categoria.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    protected $fillable = ['user_id', 'nome', 'tipo', 'icone'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transacoes(): HasMany
    {
        return $this->hasMany(Transacao::class);
    }
}
```

- [ ] **Step 4: Create `Transacao.php`**

```php
<?php

namespace App\Models;

use App\Enums\StatusTransacao;
use App\Enums\TipoTransacao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transacao extends Model
{
    protected $fillable = [
        'user_id', 'conta_id', 'cartao_id', 'tipo', 'valor',
        'data', 'categoria_id', 'descricao', 'status', 'recorrente',
    ];

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'data' => 'date',
            'recorrente' => 'boolean',
            'tipo' => TipoTransacao::class,
            'status' => StatusTransacao::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function conta(): BelongsTo
    {
        return $this->belongsTo(Conta::class);
    }

    public function cartao(): BelongsTo
    {
        return $this->belongsTo(CartaoCredito::class, 'cartao_id');
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function parcelas(): HasMany
    {
        return $this->hasMany(Parcela::class);
    }

    public function isDespesaCartao(): bool
    {
        return $this->tipo === TipoTransacao::Despesa && $this->cartao_id !== null;
    }

    public function isDespesa(): bool
    {
        return $this->tipo === TipoTransacao::Despesa;
    }

    public function isReceita(): bool
    {
        return $this->tipo === TipoTransacao::Receita;
    }
}
```

- [ ] **Step 5: Create `Parcela.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Parcela extends Model
{
    protected $fillable = ['transacao_id', 'numero_parcela', 'total_parcelas', 'valor', 'data_vencimento'];

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'data_vencimento' => 'date',
        ];
    }

    public function transacao(): BelongsTo
    {
        return $this->belongsTo(Transacao::class);
    }
}
```

- [ ] **Step 6: Create `LimiteMensal.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LimiteMensal extends Model
{
    protected $fillable = ['user_id', 'mes_referencia', 'valor_global', 'status'];

    protected function casts(): array
    {
        return [
            'valor_global' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function limitesCategoria(): HasMany
    {
        return $this->hasMany(LimiteCategoria::class);
    }
}
```

- [ ] **Step 7: Create `LimiteCategoria.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LimiteCategoria extends Model
{
    protected $table = 'limites_categoria';

    protected $fillable = ['limite_mensal_id', 'categoria_id', 'valor_limite'];

    protected function casts(): array
    {
        return [
            'valor_limite' => 'decimal:2',
        ];
    }

    public function limiteMensal(): BelongsTo
    {
        return $this->belongsTo(LimiteMensal::class);
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }
}
```

- [ ] **Step 8: Create `Orcamento.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Orcamento extends Model
{
    protected $fillable = ['user_id', 'categoria_id', 'valor_limite', 'mes_referencia'];

    protected function casts(): array
    {
        return [
            'valor_limite' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }
}
```

- [ ] **Step 9: Create `Alerta.php`**

```php
<?php

namespace App\Models;

use App\Enums\TipoAlerta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alerta extends Model
{
    protected $fillable = ['user_id', 'tipo', 'ativo', 'config'];

    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
            'config' => 'array',
            'tipo' => TipoAlerta::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

- [ ] **Step 10: Update `User.php` with relationships**

```php
<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }

    public function contas(): HasMany
    {
        return $this->hasMany(Conta::class);
    }

    public function cartoesCredito(): HasMany
    {
        return $this->hasMany(CartaoCredito::class);
    }

    public function transacoes(): HasMany
    {
        return $this->hasMany(Transacao::class);
    }

    public function limitesMensais(): HasMany
    {
        return $this->hasMany(LimiteMensal::class);
    }

    public function alertas(): HasMany
    {
        return $this->hasMany(Alerta::class);
    }
}
```

- [ ] **Step 11: Verify models load correctly**

```bash
php artisan tinker --execute="echo 'Models OK';"
```

Expected: no errors

- [ ] **Step 12: Commit**

```bash
git add app/Models/ app/Models/User.php
git commit -m "feat: add Eloquent models with relationships"
```

---

### Task 5: DTOs

**Files:**
- Create: `app/DTOs/SaldoDisponivelDTO.php`
- Create: `app/DTOs/LimitePessoalDTO.php`
- Create: `app/DTOs/DashboardDTO.php`

**Interfaces:**
- Consumes: nothing
- Produces: DTO classes used by Services and Controllers

- [ ] **Step 1: Create `SaldoDisponivelDTO.php`**

```php
<?php

namespace App\DTOs;

class SaldoDisponivelDTO
{
    public function __construct(
        public readonly string $saldoDisponivelReal,
        public readonly string $saldoContas,
        public readonly string $totalReceitasPrevistas,
        public readonly string $totalDespesasFixas,
        public readonly string $totalFaturaAtual,
        public readonly string $totalFaturaFutura,
        public readonly string $dataCalculo,
    ) {}

    public function toArray(): array
    {
        return [
            'saldo_disponivel_real' => $this->saldoDisponivelReal,
            'saldo_contas' => $this->saldoContas,
            'total_receitas_previstas' => $this->totalReceitasPrevistas,
            'total_despesas_fixas' => $this->totalDespesasFixas,
            'total_fatura_atual' => $this->totalFaturaAtual,
            'total_fatura_futura' => $this->totalFaturaFutura,
            'data_calculo' => $this->dataCalculo,
        ];
    }
}
```

- [ ] **Step 2: Create `LimitePessoalDTO.php`**

```php
<?php

namespace App\DTOs;

class LimitePessoalDTO
{
    public function __construct(
        public readonly ?string $limiteGlobal,
        public readonly string $totalGastoNoMes,
        public readonly string $saldoRestante,
        public readonly string $mesReferencia,
        public readonly array $limitesPorCategoria,
    ) {}

    public function toArray(): array
    {
        return [
            'limite_global' => $this->limiteGlobal,
            'total_gasto_no_mes' => $this->totalGastoNoMes,
            'saldo_restante' => $this->saldoRestante,
            'mes_referencia' => $this->mesReferencia,
            'limites_por_categoria' => $this->limitesPorCategoria,
        ];
    }
}
```

- [ ] **Step 3: Create `DashboardDTO.php`**

```php
<?php

namespace App\DTOs;

class DashboardDTO
{
    public function __construct(
        public readonly array $saldoDisponivel,
        public readonly array $limitePessoal,
        public readonly array $faturas,
        public readonly array $gastosPorCategoria,
        public readonly array $projecao,
        public readonly array $alertas,
        public readonly string $disponivelFinal,
    ) {}

    public function toArray(): array
    {
        return [
            'saldo_disponivel' => $this->saldoDisponivel,
            'limite_pessoal' => $this->limitePessoal,
            'faturas' => $this->faturas,
            'gastos_por_categoria' => $this->gastosPorCategoria,
            'projecao' => $this->projecao,
            'alertas' => $this->alertas,
            'disponivel_final' => $this->disponivelFinal,
        ];
    }
}
```

- [ ] **Step 4: Commit**

```bash
git add app/DTOs/
git commit -m "feat: add DTOs for saldo, limite, and dashboard"
```

---

### Task 6: SaldoDisponivelService (CORE)

**Files:**
- Create: `app/Services/SaldoDisponivelService.php`
- Create: `tests/Feature/SaldoDisponivelServiceTest.php`

**Interfaces:**
- Consumes: `User` model, `Transacao` model, `Conta` model, `CartaoCredito` model, `Parcela` model
- Produces: `SaldoDisponivelDTO`
  - Method: `calcular(User $user, ?string $mesReferencia = null): SaldoDisponivelDTO`

- [ ] **Step 1: Create `SaldoDisponivelService.php`**

```php
<?php

namespace App\Services;

use App\DTOs\SaldoDisponivelDTO;
use App\Models\Transacao;
use App\Models\User;
use App\Enums\TipoTransacao;
use App\Enums\StatusTransacao;
use App\Models\Parcela;
use Illuminate\Support\Facades\DB;

class SaldoDisponivelService
{
    public function calcular(User $user, ?string $mesReferencia = null): SaldoDisponivelDTO
    {
        $mes = $mesReferencia ?? now()->format('Y-m');

        $saldoContas = $user->contas()->sum('saldo_atual');

        $receitasPrevistas = Transacao::where('user_id', $user->id)
            ->where('tipo', TipoTransacao::Receita->value)
            ->where('status', StatusTransacao::Pendente->value)
            ->whereMonth('data', substr($mes, 5))
            ->whereYear('data', substr($mes, 0, 4))
            ->sum('valor');

        $despesasFixas = Transacao::where('user_id', $user->id)
            ->where('tipo', TipoTransacao::Despesa->value)
            ->where('recorrente', true)
            ->whereMonth('data', substr($mes, 5))
            ->whereYear('data', substr($mes, 0, 4))
            ->sum('valor');

        $faturaAtual = $this->calcularFaturaAtual($user);

        $faturaFutura = $this->calcularFaturaFutura($user, $mes);

        $saldoDisponivel = $saldoContas + $receitasPrevistas - $despesasFixas - $faturaAtual - $faturaFutura;

        return new SaldoDisponivelDTO(
            saldoDisponivelReal: number_format($saldoDisponivel, 2, '.', ''),
            saldoContas: number_format($saldoContas, 2, '.', ''),
            totalReceitasPrevistas: number_format($receitasPrevistas, 2, '.', ''),
            totalDespesasFixas: number_format($despesasFixas, 2, '.', ''),
            totalFaturaAtual: number_format($faturaAtual, 2, '.', ''),
            totalFaturaFutura: number_format($faturaFutura, 2, '.', ''),
            dataCalculo: now()->toIso8601String(),
        );
    }

    private function calcularFaturaAtual(User $user): float
    {
        $total = 0;
        foreach ($user->cartoesCredito as $cartao) {
            $fechamento = $cartao->dia_fechamento;
            $hoje = now()->day;
            $mes = now()->month;
            $ano = now()->year;

            if ($hoje > $fechamento) {
                $mesProximo = $mes + 1;
                $anoProximo = $ano;
                if ($mesProximo > 12) {
                    $mesProximo = 1;
                    $anoProximo++;
                }
                $inicio = now()->setDate($ano, $mes, $fechamento + 1)->startOfDay();
                $fim = now()->setDate($anoProximo, $mesProximo, $fechamento)->endOfDay();
            } else {
                $mesAnterior = $mes - 1;
                $anoAnterior = $ano;
                if ($mesAnterior < 1) {
                    $mesAnterior = 12;
                    $anoAnterior--;
                }
                $inicio = now()->setDate($anoAnterior, $mesAnterior, $fechamento + 1)->startOfDay();
                $fim = now()->setDate($ano, $mes, $fechamento)->endOfDay();
            }

            $total += Transacao::where('cartao_id', $cartao->id)
                ->where('tipo', TipoTransacao::Despesa->value)
                ->whereBetween('data', [$inicio, $fim])
                ->sum('valor');
        }
        return $total;
    }

    private function calcularFaturaFutura(User $user, string $mesReferencia): float
    {
        $ano = (int) substr($mesReferencia, 0, 4);
        $mes = (int) substr($mesReferencia, 5, 2);

        $totalParcelas = Parcela::whereHas('transacao', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        })
            ->whereYear('data_vencimento', $ano)
            ->whereMonth('data_vencimento', $mes)
            ->where('pago', false)
            ->sum('valor');

        return $totalParcelas;
    }
}
```

- [ ] **Step 2: Create the test file**

```php
<?php

namespace Tests\Feature;

use App\Enums\StatusTransacao;
use App\Enums\TipoTransacao;
use App\Models\CartaoCredito;
use App\Models\Conta;
use App\Models\Transacao;
use App\Models\User;
use App\Services\SaldoDisponivelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaldoDisponivelServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_calcula_saldo_sem_transacoes(): void
    {
        $user = User::factory()->create();
        Conta::factory()->create(['user_id' => $user->id, 'saldo_atual' => 5000]);

        $service = app(SaldoDisponivelService::class);
        $dto = $service->calcular($user);

        $this->assertEquals(5000, (float) $dto->saldoDisponivelReal);
        $this->assertEquals(5000, (float) $dto->saldoContas);
    }

    public function test_calcula_saldo_com_receitas_e_despesas(): void
    {
        $user = User::factory()->create();
        Conta::factory()->create(['user_id' => $user->id, 'saldo_atual' => 3000]);

        Transacao::factory()->create([
            'user_id' => $user->id,
            'tipo' => TipoTransacao::Receita,
            'valor' => 2000,
            'status' => StatusTransacao::Pendente,
            'data' => now(),
        ]);

        Transacao::factory()->create([
            'user_id' => $user->id,
            'tipo' => TipoTransacao::Despesa,
            'valor' => 500,
            'recorrente' => true,
            'data' => now(),
        ]);

        $service = app(SaldoDisponivelService::class);
        $dto = $service->calcular($user);

        $this->assertEquals(4500, (float) $dto->saldoDisponivelReal);
    }

    public function test_calcula_saldo_com_fatura_cartao(): void
    {
        $user = User::factory()->create();
        Conta::factory()->create(['user_id' => $user->id, 'saldo_atual' => 5000]);
        $cartao = CartaoCredito::factory()->create([
            'user_id' => $user->id,
            'dia_fechamento' => now()->day > 15 ? now()->day + 1 : now()->day - 1,
        ]);

        Transacao::factory()->create([
            'user_id' => $user->id,
            'cartao_id' => $cartao->id,
            'tipo' => TipoTransacao::Despesa,
            'valor' => 1000,
            'data' => now(),
        ]);

        $service = app(SaldoDisponivelService::class);
        $dto = $service->calcular($user);

        $this->assertEquals(4000, (float) $dto->saldoDisponivelReal);
    }

    public function test_saldo_disponivel_negativo(): void
    {
        $user = User::factory()->create();
        Conta::factory()->create(['user_id' => $user->id, 'saldo_atual' => 100]);

        $cartao = CartaoCredito::factory()->create([
            'user_id' => $user->id,
            'dia_fechamento' => now()->addDays(5)->day,
        ]);

        Transacao::factory()->create([
            'user_id' => $user->id,
            'cartao_id' => $cartao->id,
            'tipo' => TipoTransacao::Despesa,
            'valor' => 500,
            'data' => now(),
        ]);

        $service = app(SaldoDisponivelService::class);
        $dto = $service->calcular($user);

        $this->assertLessThan(0, (float) $dto->saldoDisponivelReal);
    }
}
```

- [ ] **Step 3: Run tests to verify they fail (no database)**

```bash
php artisan test --filter=SaldoDisponivelServiceTest --env=testing 2>&1 | tail -5
```

Expected: Tests fail because DB tables don't exist yet

- [ ] **Step 4: Run factories and migration setup, then tests**

```bash
php artisan migrate:fresh --env=testing
php artisan test --filter=SaldoDisponivelServiceTest --env=testing
```

Expected: All tests pass

- [ ] **Step 5: Commit**

```bash
git add app/Services/SaldoDisponivelService.php tests/Feature/SaldoDisponivelServiceTest.php
git commit -m "feat: add SaldoDisponivelService with tests"
```

---

### Task 7: LimitePessoalService

**Files:**
- Create: `app/Services/LimitePessoalService.php`
- Create: `tests/Feature/LimitePessoalServiceTest.php`

**Interfaces:**
- Consumes: `User`, `LimiteMensal`, `Transacao` models
- Produces: `LimitePessoalDTO`
  - Method: `calcular(User $user, ?string $mesReferencia = null): LimitePessoalDTO`

- [ ] **Step 1: Create `LimitePessoalService.php`**

```php
<?php

namespace App\Services;

use App\DTOs\LimitePessoalDTO;
use App\Enums\TipoTransacao;
use App\Models\LimiteMensal;
use App\Models\User;

class LimitePessoalService
{
    public function calcular(User $user, ?string $mesReferencia = null): LimitePessoalDTO
    {
        $mes = $mesReferencia ?? now()->format('Y-m');

        $limite = LimiteMensal::where('user_id', $user->id)
            ->where('mes_referencia', $mes)
            ->where('status', 'ativo')
            ->first();

        $totalGasto = $user->transacoes()
            ->where('tipo', TipoTransacao::Despesa)
            ->whereMonth('data', (int) substr($mes, 5, 2))
            ->whereYear('data', (int) substr($mes, 0, 4))
            ->sum('valor');

        $limitesPorCategoria = [];
        if ($limite) {
            foreach ($limite->limitesCategoria as $lc) {
                $gasto = $user->transacoes()
                    ->where('categoria_id', $lc->categoria_id)
                    ->whereMonth('data', (int) substr($mes, 5, 2))
                    ->whereYear('data', (int) substr($mes, 0, 4))
                    ->sum('valor');

                $limitesPorCategoria[] = [
                    'categoria' => $lc->categoria->nome,
                    'limite' => (float) $lc->valor_limite,
                    'gasto' => (float) $gasto,
                    'restante' => (float) $lc->valor_limite - (float) $gasto,
                ];
            }
        }

        return new LimitePessoalDTO(
            limiteGlobal: $limite ? number_format((float) $limite->valor_global, 2, '.', '') : null,
            totalGastoNoMes: number_format($totalGasto, 2, '.', ''),
            saldoRestante: $limite
                ? number_format(max(0, (float) $limite->valor_global - $totalGasto), 2, '.', '')
                : '0.00',
            mesReferencia: $mes,
            limitesPorCategoria: $limitesPorCategoria,
        );
    }
}
```

- [ ] **Step 2: Create test file**

```php
<?php

namespace Tests\Feature;

use App\Enums\TipoTransacao;
use App\Models\LimiteMensal;
use App\Models\Transacao;
use App\Models\User;
use App\Services\LimitePessoalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LimitePessoalServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_sem_limite_definido_retorna_null(): void
    {
        $user = User::factory()->create();

        $service = app(LimitePessoalService::class);
        $dto = $service->calcular($user);

        $this->assertNull($dto->limiteGlobal);
        $this->assertEquals('0.00', $dto->saldoRestante);
    }

    public function test_com_limite_sem_gastos(): void
    {
        $user = User::factory()->create();
        LimiteMensal::factory()->create([
            'user_id' => $user->id,
            'mes_referencia' => now()->format('Y-m'),
            'valor_global' => 3000,
        ]);

        $service = app(LimitePessoalService::class);
        $dto = $service->calcular($user);

        $this->assertEquals('3000.00', $dto->limiteGlobal);
        $this->assertEquals('3000.00', $dto->saldoRestante);
    }

    public function test_com_gastos_dentro_do_limite(): void
    {
        $user = User::factory()->create();
        LimiteMensal::factory()->create([
            'user_id' => $user->id,
            'mes_referencia' => now()->format('Y-m'),
            'valor_global' => 3000,
        ]);

        Transacao::factory()->create([
            'user_id' => $user->id,
            'tipo' => TipoTransacao::Despesa,
            'valor' => 1200,
            'data' => now(),
        ]);

        $service = app(LimitePessoalService::class);
        $dto = $service->calcular($user);

        $this->assertEquals('1200.00', $dto->totalGastoNoMes);
        $this->assertEquals('1800.00', $dto->saldoRestante);
    }

    public function test_gastos_ultrapassam_limite(): void
    {
        $user = User::factory()->create();
        LimiteMensal::factory()->create([
            'user_id' => $user->id,
            'mes_referencia' => now()->format('Y-m'),
            'valor_global' => 1000,
        ]);

        Transacao::factory()->create([
            'user_id' => $user->id,
            'tipo' => TipoTransacao::Despesa,
            'valor' => 1500,
            'data' => now(),
        ]);

        $service = app(LimitePessoalService::class);
        $dto = $service->calcular($user);

        $this->assertEquals('1500.00', $dto->totalGastoNoMes);
        $this->assertEquals('0.00', $dto->saldoRestante);
    }
}
```

- [ ] **Step 3: Run tests**

```bash
php artisan test --filter=LimitePessoalServiceTest --env=testing
```

Expected: All tests pass

- [ ] **Step 4: Commit**

```bash
git add app/Services/LimitePessoalService.php tests/Feature/LimitePessoalServiceTest.php
git commit -m "feat: add LimitePessoalService with tests"
```

---

### Task 8: FaturaService

**Files:**
- Create: `app/Services/FaturaService.php`
- Create: `tests/Feature/FaturaServiceTest.php`

**Interfaces:**
- Consumes: `User`, `CartaoCredito`, `Transacao`, `Parcela`
- Produces:
  - `calcularFaturaAtual(User $user): array` — fatura total e por cartão
  - `calcularFaturaFutura(User $user): array` — faturas futuras com parcelas

- [ ] **Step 1: Create `FaturaService.php`**

```php
<?php

namespace App\Services;

use App\Enums\TipoTransacao;
use App\Models\User;

class FaturaService
{
    public function calcularFaturaAtual(User $user): array
    {
        $faturas = [];
        $totalGeral = 0;

        foreach ($user->cartoesCredito as $cartao) {
            $fechamento = $cartao->dia_fechamento;
            $hoje = now()->day;
            $mes = now()->month;
            $ano = now()->year;

            if ($hoje > $fechamento) {
                $inicio = now()->setDate($ano, $mes, $fechamento + 1)->startOfDay();
                $fim = now()->setDate($ano, $mes + 1, $fechamento)->endOfDay();
                $mesFatura = now()->setDate($ano, $mes + 1, 1)->format('Y-m');
            } else {
                $inicio = now()->setDate($ano, $mes - 1, $fechamento + 1)->startOfDay();
                $fim = now()->setDate($ano, $mes, $fechamento)->endOfDay();
                $mesFatura = now()->format('Y-m');
            }

            $valor = $user->transacoes()
                ->where('cartao_id', $cartao->id)
                ->where('tipo', TipoTransacao::Despesa)
                ->whereBetween('data', [$inicio, $fim])
                ->sum('valor');

            $faturas[] = [
                'cartao_id' => $cartao->id,
                'cartao_nome' => $cartao->nome,
                'valor' => (float) $valor,
                'mes_referencia' => $mesFatura,
                'dia_vencimento' => $cartao->dia_vencimento,
                'limite' => (float) $cartao->limite,
                'limite_disponivel' => (float) $cartao->limite - (float) $valor,
            ];

            $totalGeral += (float) $valor;
        }

        return [
            'faturas' => $faturas,
            'total_geral' => $totalGeral,
        ];
    }

    public function calcularFaturaFutura(User $user): array
    {
        $totalParcelas = 0;
        $detalhes = [];

        foreach ($user->cartoesCredito as $cartao) {
            $transacoesParceladas = $user->transacoes()
                ->where('cartao_id', $cartao->id)
                ->where('tipo', TipoTransacao::Despesa)
                ->whereHas('parcelas', function ($q) {
                    $q->where('data_vencimento', '>', now());
                })
                ->get();

            foreach ($transacoesParceladas as $transacao) {
                $parcelasFuturas = $transacao->parcelas()
                    ->where('data_vencimento', '>', now())
                    ->get();

                foreach ($parcelasFuturas as $parcela) {
                    $totalParcelas += (float) $parcela->valor;
                    $detalhes[] = [
                        'transacao_descricao' => $transacao->descricao,
                        'parcela' => $parcela->numero_parcela . '/' . $parcela->total_parcelas,
                        'valor' => (float) $parcela->valor,
                        'vencimento' => $parcela->data_vencimento->format('Y-m-d'),
                    ];
                }
            }
        }

        return [
            'total_parcelas_futuras' => $totalParcelas,
            'detalhes' => $detalhes,
        ];
    }
}
```

- [ ] **Step 2: Create test file**

```php
<?php

namespace Tests\Feature;

use App\Enums\TipoTransacao;
use App\Models\CartaoCredito;
use App\Models\Parcela;
use App\Models\Transacao;
use App\Models\User;
use App\Services\FaturaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaturaServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_fatura_atual_sem_compras(): void
    {
        $user = User::factory()->create();
        CartaoCredito::factory()->create(['user_id' => $user->id, 'nome' => 'Nubank']);

        $service = app(FaturaService::class);
        $result = $service->calcularFaturaAtual($user);

        $this->assertEquals(0, $result['total_geral']);
        $this->assertCount(1, $result['faturas']);
    }

    public function test_fatura_atual_com_compras(): void
    {
        $user = User::factory()->create();
        $cartao = CartaoCredito::factory()->create([
            'user_id' => $user->id,
            'dia_fechamento' => now()->day > 15 ? 28 : 5,
        ]);

        Transacao::factory()->count(3)->create([
            'user_id' => $user->id,
            'cartao_id' => $cartao->id,
            'tipo' => TipoTransacao::Despesa,
            'valor' => 100,
            'data' => now(),
        ]);

        $service = app(FaturaService::class);
        $result = $service->calcularFaturaAtual($user);

        $this->assertEquals(300, $result['total_geral']);
    }

    public function test_fatura_futura_com_parcelas(): void
    {
        $user = User::factory()->create();
        $cartao = CartaoCredito::factory()->create(['user_id' => $user->id]);

        $transacao = Transacao::factory()->create([
            'user_id' => $user->id,
            'cartao_id' => $cartao->id,
            'tipo' => TipoTransacao::Despesa,
            'valor' => 600,
            'descricao' => 'Curso online',
        ]);

        Parcela::factory()->count(6)->create([
            'transacao_id' => $transacao->id,
            'numero_parcela' => 1,
            'total_parcelas' => 6,
            'valor' => 100,
            'data_vencimento' => now()->addMonths(1),
        ]);

        $service = app(FaturaService::class);
        $result = $service->calcularFaturaFutura($user);

        $this->assertEquals(600, $result['total_parcelas_futuras']);
        $this->assertCount(6, $result['detalhes']);
    }
}
```

- [ ] **Step 3: Run tests**

```bash
php artisan test --filter=FaturaServiceTest --env=testing
```

Expected: All tests pass

- [ ] **Step 4: Commit**

```bash
git add app/Services/FaturaService.php tests/Feature/FaturaServiceTest.php
git commit -m "feat: add FaturaService with tests"
```

---

### Task 9: ProjecaoService

**Files:**
- Create: `app/Services/ProjecaoService.php`
- Create: `tests/Feature/ProjecaoServiceTest.php`

**Interfaces:**
- Consumes: `SaldoDisponivelService`, `FaturaService`
- Produces:
  - `projetar(User $user, int $meses = 6): array` — projeção mês a mês

- [ ] **Step 1: Create `ProjecaoService.php`**

```php
<?php

namespace App\Services;

use App\Enums\TipoTransacao;
use App\Models\User;

class ProjecaoService
{
    public function __construct(
        private SaldoDisponivelService $saldoService,
        private FaturaService $faturaService,
    ) {}

    public function projetar(User $user, int $meses = 6): array
    {
        $projecao = [];

        for ($i = 0; $i < $meses; $i++) {
            $mesReferencia = now()->addMonths($i)->format('Y-m');
            $saldo = $this->saldoService->calcular($user, $mesReferencia);

            $projecao[] = [
                'mes_referencia' => $mesReferencia,
                'saldo_projetado' => $saldo->saldoDisponivelReal,
                'receitas' => $saldo->totalReceitasPrevistas,
                'despesas_fixas' => $saldo->totalDespesasFixas,
                'fatura' => bcadd($saldo->totalFaturaAtual, $saldo->totalFaturaFutura, 2),
            ];
        }

        return $projecao;
    }
}
```

- [ ] **Step 2: Create test file**

```php
<?php

namespace Tests\Feature;

use App\Enums\TipoTransacao;
use App\Models\Conta;
use App\Models\Transacao;
use App\Models\User;
use App\Services\ProjecaoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjecaoServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_projecao_6_meses(): void
    {
        $user = User::factory()->create();
        Conta::factory()->create(['user_id' => $user->id, 'saldo_atual' => 5000]);

        Transacao::factory()->create([
            'user_id' => $user->id,
            'tipo' => TipoTransacao::Despesa,
            'valor' => 1000,
            'recorrente' => true,
            'data' => now(),
        ]);

        Transacao::factory()->create([
            'user_id' => $user->id,
            'tipo' => TipoTransacao::Receita,
            'valor' => 5000,
            'status' => 'pendente',
            'data' => now(),
        ]);

        $service = app(ProjecaoService::class);
        $result = $service->projetar($user, 6);

        $this->assertCount(6, $result);
        $this->assertEquals(now()->format('Y-m'), $result[0]['mes_referencia']);
    }

    public function test_projecao_mes_atual_igual_saldo_service(): void
    {
        $user = User::factory()->create();
        Conta::factory()->create(['user_id' => $user->id, 'saldo_atual' => 3000]);

        $service = app(ProjecaoService::class);
        $result = $service->projetar($user, 1);

        $this->assertCount(1, $result);
        $this->assertArrayHasKey('saldo_projetado', $result[0]);
        $this->assertArrayHasKey('receitas', $result[0]);
    }
}
```

- [ ] **Step 3: Run tests**

```bash
php artisan test --filter=ProjecaoServiceTest --env=testing
```

Expected: All tests pass

- [ ] **Step 4: Commit**

```bash
git add app/Services/ProjecaoService.php tests/Feature/ProjecaoServiceTest.php
git commit -m "feat: add ProjecaoService with tests"
```

---

### Task 10: AlertaService

**Files:**
- Create: `app/Services/AlertaService.php`
- Create: `tests/Feature/AlertaServiceTest.php`

**Interfaces:**
- Consumes: `User`, `LimitePessoalService`, `SaldoDisponivelService`, `FaturaService`
- Produces:
  - `verificar(User $user): array` — lista de alertas ativos

- [ ] **Step 1: Create `AlertaService.php`**

```php
<?php

namespace App\Services;

use App\Enums\TipoAlerta;
use App\Models\User;

class AlertaService
{
    public function __construct(
        private SaldoDisponivelService $saldoService,
        private LimitePessoalService $limiteService,
        private FaturaService $faturaService,
    ) {}

    public function verificar(User $user): array
    {
        $alertas = [];
        $configs = $user->alertas()->where('ativo', true)->get()->keyBy('tipo');

        $saldo = $this->saldoService->calcular($user);
        $limite = $this->limiteService->calcular($user);

        if ((float) $saldo->saldoDisponivelReal < 0) {
            $alertas[] = [
                'tipo' => TipoAlerta::SaldoNegativo->value,
                'mensagem' => 'Seu saldo disponível está negativo: R$ ' . $saldo->saldoDisponivelReal,
                'gravidade' => 'critico',
            ];
        }

        if ($limite->limiteGlobal !== null && $configs->has(TipoAlerta::LimiteProximo->value)) {
            $config = $configs->get(TipoAlerta::LimiteProximo->value)->config ?? [];
            $porcentagem = $config['porcentagem'] ?? 80;
            $limiteGlobal = (float) $limite->limiteGlobal;
            $gasto = (float) $limite->totalGastoNoMes;

            if ($limiteGlobal > 0 && ($gasto / $limiteGlobal) * 100 >= $porcentagem) {
                $alertas[] = [
                    'tipo' => TipoAlerta::LimiteProximo->value,
                    'mensagem' => "Você já gastou {$porcentagem}% do seu limite mensal (R$ {$limite->totalGastoNoMes} de R$ {$limite->limiteGlobal})",
                    'gravidade' => $gasto >= $limiteGlobal ? 'critico' : 'atencao',
                ];
            }
        }

        $faturas = $this->faturaService->calcularFaturaAtual($user);
        if (isset($configs->get(TipoAlerta::FaturaElevada->value)->config)) {
            $config = $configs->get(TipoAlerta::FaturaElevada->value)->config ?? [];
            $porcentagem = $config['porcentagem'] ?? 30;
            $receitas = Transacao::where('user_id', $user->id)
                ->where('tipo', 'receita')
                ->whereMonth('data', now()->month)
                ->sum('valor');

            if ($receitas > 0 && ($faturas['total_geral'] / $receitas) * 100 > $porcentagem) {
                $alertas[] = [
                    'tipo' => TipoAlerta::FaturaElevada->value,
                    'mensagem' => "Sua fatura atual (R$ {$faturas['total_geral']}) representa mais de {$porcentagem}% da sua receita",
                    'gravidade' => 'atencao',
                ];
            }
        }

        return $alertas;
    }
}
```

- [ ] **Step 2: Create test file**

```php
<?php

namespace Tests\Feature;

use App\Enums\TipoAlerta;
use App\Models\Alerta;
use App\Models\Conta;
use App\Models\User;
use App\Services\AlertaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlertaServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_alerta_saldo_negativo(): void
    {
        $user = User::factory()->create();
        Conta::factory()->create(['user_id' => $user->id, 'saldo_atual' => -100]);

        $service = app(AlertaService::class);
        $alertas = $service->verificar($user);

        $this->assertCount(1, $alertas);
        $this->assertEquals(TipoAlerta::SaldoNegativo->value, $alertas[0]['tipo']);
    }

    public function test_sem_alertas_quando_tudo_ok(): void
    {
        $user = User::factory()->create();
        Conta::factory()->create(['user_id' => $user->id, 'saldo_atual' => 5000]);

        $service = app(AlertaService::class);
        $alertas = $service->verificar($user);

        $this->assertCount(0, $alertas);
    }

    public function test_alerta_limite_proximo(): void
    {
        $user = User::factory()->create();
        Conta::factory()->create(['user_id' => $user->id, 'saldo_atual' => 5000]);

        Alerta::factory()->create([
            'user_id' => $user->id,
            'tipo' => TipoAlerta::LimiteProximo,
            'ativo' => true,
            'config' => ['porcentagem' => 50],
        ]);

        \App\Models\LimiteMensal::factory()->create([
            'user_id' => $user->id,
            'mes_referencia' => now()->format('Y-m'),
            'valor_global' => 1000,
        ]);

        \App\Models\Transacao::factory()->count(3)->create([
            'user_id' => $user->id,
            'tipo' => 'despesa',
            'valor' => 200,
            'data' => now(),
        ]);

        $service = app(AlertaService::class);
        $alertas = $service->verificar($user);

        $this->assertNotEmpty($alertas);
    }
}
```

- [ ] **Step 3: Run tests**

```bash
php artisan test --filter=AlertaServiceTest --env=testing
```

Expected: All tests pass

- [ ] **Step 4: Commit**

```bash
git add app/Services/AlertaService.php tests/Feature/AlertaServiceTest.php
git commit -m "feat: add AlertaService with tests"
```

---

### Task 11: DashboardService

**Files:**
- Create: `app/Services/DashboardService.php`
- Create: `tests/Feature/DashboardServiceTest.php`

**Interfaces:**
- Consumes: `SaldoDisponivelService`, `LimitePessoalService`, `FaturaService`, `ProjecaoService`, `AlertaService`
- Produces: `DashboardDTO`
  - Method: `obterDados(User $user): DashboardDTO`

- [ ] **Step 1: Create `DashboardService.php`**

```php
<?php

namespace App\Services;

use App\DTOs\DashboardDTO;
use App\Models\User;

class DashboardService
{
    public function __construct(
        private SaldoDisponivelService $saldoService,
        private LimitePessoalService $limiteService,
        private FaturaService $faturaService,
        private ProjecaoService $projecaoService,
        private AlertaService $alertaService,
    ) {}

    public function obterDados(User $user): DashboardDTO
    {
        $saldo = $this->saldoService->calcular($user);
        $limite = $this->limiteService->calcular($user);
        $faturaAtual = $this->faturaService->calcularFaturaAtual($user);
        $faturaFutura = $this->faturaService->calcularFaturaFutura($user);
        $projecao = $this->projecaoService->projetar($user, 3);
        $alertas = $this->alertaService->verificar($user);

        $gastosPorCategoria = $user->transacoes()
            ->selectRaw('categoria_id, SUM(valor) as total')
            ->where('tipo', 'despesa')
            ->whereMonth('data', now()->month)
            ->whereYear('data', now()->year)
            ->groupBy('categoria_id')
            ->with('categoria')
            ->get()
            ->map(fn($t) => [
                'categoria' => $t->categoria?->nome ?? 'Sem categoria',
                'total' => (float) $t->total,
            ])
            ->sortByDesc('total')
            ->take(5)
            ->values()
            ->toArray();

        $disponivelFinal = $saldo->saldoDisponivelReal;
        if ($limite->limiteGlobal !== null) {
            $disponivelFinal = (string) min(
                (float) $saldo->saldoDisponivelReal,
                (float) $limite->saldoRestante
            );
        }

        return new DashboardDTO(
            saldoDisponivel: $saldo->toArray(),
            limitePessoal: $limite->toArray(),
            faturas: [
                'atual' => $faturaAtual,
                'futura' => $faturaFutura,
            ],
            gastosPorCategoria: $gastosPorCategoria,
            projecao: $projecao,
            alertas: $alertas,
            disponivelFinal: number_format((float) $disponivelFinal, 2, '.', ''),
        );
    }
}
```

- [ ] **Step 2: Create test file**

```php
<?php

namespace Tests\Feature;

use App\Models\Conta;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_obter_dados_retorna_dashboard_completo(): void
    {
        $user = User::factory()->create();
        Conta::factory()->create(['user_id' => $user->id, 'saldo_atual' => 5000]);

        $service = app(DashboardService::class);
        $dashboard = $service->obterDados($user);

        $this->assertArrayHasKey('saldo_disponivel', $dashboard->toArray());
        $this->assertArrayHasKey('limite_pessoal', $dashboard->toArray());
        $this->assertArrayHasKey('faturas', $dashboard->toArray());
        $this->assertArrayHasKey('gastos_por_categoria', $dashboard->toArray());
        $this->assertArrayHasKey('projecao', $dashboard->toArray());
        $this->assertArrayHasKey('alertas', $dashboard->toArray());
        $this->assertArrayHasKey('disponivel_final', $dashboard->toArray());
    }

    public function test_disponivel_final_considera_menor_valor(): void
    {
        $user = User::factory()->create();
        Conta::factory()->create(['user_id' => $user->id, 'saldo_atual' => 5000]);

        \App\Models\LimiteMensal::factory()->create([
            'user_id' => $user->id,
            'mes_referencia' => now()->format('Y-m'),
            'valor_global' => 1000,
        ]);

        $service = app(DashboardService::class);
        $dashboard = $service->obterDados($user);

        $this->assertEquals('1000.00', $dashboard->disponivelFinal);
    }
}
```

- [ ] **Step 3: Run tests**

```bash
php artisan test --filter=DashboardServiceTest --env=testing
```

Expected: All tests pass

- [ ] **Step 4: Commit**

```bash
git add app/Services/DashboardService.php tests/Feature/DashboardServiceTest.php
git commit -m "feat: add DashboardService with tests"
```

---

### Task 12: Actions (CriarTransacao + SimularImpacto)

**Files:**
- Create: `app/Actions/Transacao/CriarTransacaoAction.php`
- Create: `app/Actions/Transacao/SimularImpactoAction.php`
- Modify: `app/Models/User.php` (add SaldoDisponivelService to app container)
- Create: `tests/Unit/Actions/CriarTransacaoActionTest.php`

**Interfaces:**
- Consumes: `User`, `Transacao`, `Parcela`, `SaldoDisponivelService`, `LimitePessoalService`
- Produces: `CriarTransacaoAction::executar(array $data): Transacao`
- Produces: `SimularImpactoAction::executar(array $data): array`

- [ ] **Step 1: Create `CriarTransacaoAction.php`**

```php
<?php

namespace App\Actions\Transacao;

use App\Enums\TipoTransacao;
use App\Models\Parcela;
use App\Models\Transacao;

class CriarTransacaoAction
{
    public function executar(array $data): Transacao
    {
        $transacao = Transacao::create([
            'user_id' => $data['user_id'],
            'conta_id' => $data['conta_id'] ?? null,
            'cartao_id' => $data['cartao_id'] ?? null,
            'tipo' => $data['tipo'],
            'valor' => $data['valor'],
            'data' => $data['data'] ?? now()->toDateString(),
            'categoria_id' => $data['categoria_id'] ?? null,
            'descricao' => $data['descricao'] ?? null,
            'status' => $data['status'] ?? 'pago',
            'recorrente' => $data['recorrente'] ?? false,
        ]);

        if (isset($data['parcelas']) && $data['parcelas'] > 1) {
            $valorParcela = $data['valor'] / $data['parcelas'];
            for ($i = 1; $i <= $data['parcelas']; $i++) {
                $transacao->parcelas()->create([
                    'numero_parcela' => $i,
                    'total_parcelas' => $data['parcelas'],
                    'valor' => $valorParcela,
                    'data_vencimento' => now()->addMonths($i - 1)->toDateString(),
                ]);
            }
        }

        if ($transacao->isDespesaCartao()) {
            $cartao = $transacao->cartao;
            $transacao->status = 'pendente';
            $transacao->save();
        }

        return $transacao->fresh(['parcelas', 'cartao', 'conta', 'categoria']);
    }
}
```

- [ ] **Step 2: Create `SimularImpactoAction.php`**

```php
<?php

namespace App\Actions\Transacao;

use App\Services\LimitePessoalService;
use App\Services\SaldoDisponivelService;

class SimularImpactoAction
{
    public function __construct(
        private SaldoDisponivelService $saldoService,
        private LimitePessoalService $limiteService,
    ) {}

    public function executar(array $data): array
    {
        $user = auth()->user();
        $valor = (float) $data['valor'];
        $tipo = $data['tipo'];

        $saldoAtual = $this->saldoService->calcular($user);
        $limiteAtual = $this->limiteService->calcular($user);

        if ($tipo === 'despesa') {
            $saldoDisponivelSimulado = (float) $saldoAtual->saldoDisponivelReal - $valor;
            $limiteRestanteSimulado = $limiteAtual->limiteGlobal !== null
                ? (float) $limiteAtual->saldoRestante - $valor
                : null;
        } else {
            $saldoDisponivelSimulado = (float) $saldoAtual->saldoDisponivelReal + $valor;
            $limiteRestanteSimulado = null;
        }

        $disponivelFinalSimulado = $limiteRestanteSimulado !== null
            ? min($saldoDisponivelSimulado, max(0, $limiteRestanteSimulado))
            : $saldoDisponivelSimulado;

        return [
            'saldo_disponivel_atual' => $saldoAtual->saldoDisponivelReal,
            'saldo_disponivel_simulado' => number_format($saldoDisponivelSimulado, 2, '.', ''),
            'limite_restante_atual' => $limiteAtual->saldoRestante,
            'limite_restante_simulado' => $limiteRestanteSimulado !== null
                ? number_format(max(0, $limiteRestanteSimulado), 2, '.', '')
                : null,
            'disponivel_final_simulado' => number_format($disponivelFinalSimulado, 2, '.', ''),
            'estoura_limite' => $limiteRestanteSimulado !== null && $limiteRestanteSimulado < 0,
        ];
    }
}
```

- [ ] **Step 3: Create test file**

```php
<?php

namespace Tests\Unit\Actions;

use App\Actions\Transacao\CriarTransacaoAction;
use App\Enums\TipoTransacao;
use App\Models\CartaoCredito;
use App\Models\Conta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CriarTransacaoActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_cria_transacao_simples(): void
    {
        $user = User::factory()->create();
        $conta = Conta::factory()->create(['user_id' => $user->id]);

        $action = app(CriarTransacaoAction::class);
        $transacao = $action->executar([
            'user_id' => $user->id,
            'conta_id' => $conta->id,
            'tipo' => TipoTransacao::Despesa->value,
            'valor' => 150.00,
            'descricao' => 'Supermercado',
            'categoria_id' => null,
        ]);

        $this->assertDatabaseHas('transacoes', [
            'id' => $transacao->id,
            'valor' => 150.00,
            'descricao' => 'Supermercado',
        ]);
    }

    public function test_cria_transacao_parcelada(): void
    {
        $user = User::factory()->create();
        $cartao = CartaoCredito::factory()->create(['user_id' => $user->id]);

        $action = app(CriarTransacaoAction::class);
        $transacao = $action->executar([
            'user_id' => $user->id,
            'cartao_id' => $cartao->id,
            'tipo' => TipoTransacao::Despesa->value,
            'valor' => 600.00,
            'descricao' => 'Curso',
            'parcelas' => 6,
        ]);

        $this->assertCount(6, $transacao->parcelas);
        $this->assertEquals(100.00, (float) $transacao->parcelas->first()->valor);
    }

    public function test_transacao_cartao_fica_pendente(): void
    {
        $user = User::factory()->create();
        $cartao = CartaoCredito::factory()->create(['user_id' => $user->id]);

        $action = app(CriarTransacaoAction::class);
        $transacao = $action->executar([
            'user_id' => $user->id,
            'cartao_id' => $cartao->id,
            'tipo' => TipoTransacao::Despesa->value,
            'valor' => 200.00,
            'descricao' => 'Compra cartão',
        ]);

        $this->assertEquals('pendente', $transacao->status->value ?? $transacao->status);
    }
}
```

- [ ] **Step 4: Run tests**

```bash
php artisan test --filter=CriarTransacaoActionTest --env=testing
```

Expected: All tests pass

- [ ] **Step 5: Commit**

```bash
git add app/Actions/ tests/Unit/
git commit -m "feat: add CriarTransacaoAction and SimularImpactoAction"
```

---

### Task 13: API Routes, Controllers, and Requests

**Files:**
- Create: `app/Http/Requests/StoreTransacaoRequest.php`
- Create: `app/Http/Requests/SimularTransacaoRequest.php`
- Create: `app/Http/Requests/StoreLimiteMensalRequest.php`
- Create: `app/Http/Controllers/Api/SaldoDisponivelController.php`
- Create: `app/Http/Controllers/Api/LimitePessoalController.php`
- Create: `app/Http/Controllers/Api/DashboardController.php`
- Create: `app/Http/Controllers/Api/TransacaoController.php`
- Create: `app/Http/Controllers/Api/FaturaController.php`
- Create: `app/Http/Controllers/Api/ProjecaoController.php`
- Create: `app/Http/Controllers/Api/CategoriaController.php`
- Create: `app/Http/Controllers/Api/AlertaController.php`
- Modify: `routes/api.php`
- Create: `tests/Feature/TransacaoTest.php`

**Interfaces:**
- Consumes: All Services and Actions
- Produces: REST API endpoints

- [ ] **Step 1: Create Form Requests**

```php
<?php
// app/Http/Requests/StoreTransacaoRequest.php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTransacaoRequest extends FormRequest
{
    public function authorize(): true
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'conta_id' => 'nullable|exists:contas,id',
            'cartao_id' => 'nullable|exists:cartoes_credito,id',
            'tipo' => 'required|in:receita,despesa',
            'valor' => 'required|numeric|min:0.01',
            'data' => 'nullable|date',
            'categoria_id' => 'nullable|exists:categorias,id',
            'descricao' => 'nullable|string|max:255',
            'parcelas' => 'nullable|integer|min:1|max:120',
            'recorrente' => 'nullable|boolean',
        ];
    }
}
```

```php
<?php
// app/Http/Requests/SimularTransacaoRequest.php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimularTransacaoRequest extends FormRequest
{
    public function authorize(): true
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo' => 'required|in:receita,despesa',
            'valor' => 'required|numeric|min:0.01',
        ];
    }
}
```

```php
<?php
// app/Http/Requests/StoreLimiteMensalRequest.php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLimiteMensalRequest extends FormRequest
{
    public function authorize(): true
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mes_referencia' => 'required|date_format:Y-m',
            'valor_global' => 'required|numeric|min:0',
            'limites_categoria' => 'nullable|array',
            'limites_categoria.*.categoria_id' => 'required|exists:categorias,id',
            'limites_categoria.*.valor_limite' => 'required|numeric|min:0',
        ];
    }
}
```

- [ ] **Step 2: Create API Controllers**

```php
<?php
// app/Http/Controllers/Api/DashboardController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboardService) {}

    public function __invoke(): JsonResponse
    {
        $dados = $this->dashboardService->obterDados(auth()->user());
        return response()->json($dados->toArray());
    }
}
```

```php
<?php
// app/Http/Controllers/Api/SaldoDisponivelController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SaldoDisponivelService;
use Illuminate\Http\JsonResponse;

class SaldoDisponivelController extends Controller
{
    public function __construct(private SaldoDisponivelService $saldoService) {}

    public function __invoke(): JsonResponse
    {
        $saldo = $this->saldoService->calcular(auth()->user());
        return response()->json($saldo->toArray());
    }
}
```

```php
<?php
// app/Http/Controllers/Api/LimitePessoalController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLimiteMensalRequest;
use App\Models\LimiteMensal;
use App\Services\LimitePessoalService;
use Illuminate\Http\JsonResponse;

class LimitePessoalController extends Controller
{
    public function __construct(private LimitePessoalService $limiteService) {}

    public function index(): JsonResponse
    {
        $limite = $this->limiteService->calcular(auth()->user());
        return response()->json($limite->toArray());
    }

    public function store(StoreLimiteMensalRequest $request): JsonResponse
    {
        $user = auth()->user();
        $data = $request->validated();

        $limite = LimiteMensal::updateOrCreate(
            ['user_id' => $user->id, 'mes_referencia' => $data['mes_referencia']],
            ['valor_global' => $data['valor_global'], 'status' => 'ativo'],
        );

        if (isset($data['limites_categoria'])) {
            $limite->limitesCategoria()->delete();
            foreach ($data['limites_categoria'] as $lc) {
                $limite->limitesCategoria()->create($lc);
            }
        }

        return response()->json($limite->load('limitesCategoria'), 201);
    }
}
```

```php
<?php
// app/Http/Controllers/Api/TransacaoController.php
namespace App\Http\Controllers\Api;

use App\Actions\Transacao\CriarTransacaoAction;
use App\Actions\Transacao\SimularImpactoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\SimularTransacaoRequest;
use App\Http\Requests\StoreTransacaoRequest;
use App\Models\Transacao;
use Illuminate\Http\JsonResponse;

class TransacaoController extends Controller
{
    public function __construct(
        private CriarTransacaoAction $criarAction,
        private SimularImpactoAction $simularAction,
    ) {}

    public function index(): JsonResponse
    {
        $transacoes = auth()->user()->transacoes()
            ->with(['categoria', 'conta', 'cartao', 'parcelas'])
            ->orderBy('data', 'desc')
            ->paginate(20);

        return response()->json($transacoes);
    }

    public function store(StoreTransacaoRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['user_id'] = auth()->id();

        $transacao = $this->criarAction->executar($data);

        return response()->json(
            $transacao->load(['categoria', 'conta', 'cartao', 'parcelas']),
            201,
        );
    }

    public function show(Transacao $transacao): JsonResponse
    {
        abort_if($transacao->user_id !== auth()->id(), 403);

        return response()->json($transacao->load(['categoria', 'conta', 'cartao', 'parcelas']));
    }

    public function simular(SimularTransacaoRequest $request): JsonResponse
    {
        $resultado = $this->simularAction->executar($request->validated());

        return response()->json($resultado);
    }
}
```

```php
<?php
// app/Http/Controllers/Api/FaturaController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FaturaService;
use Illuminate\Http\JsonResponse;

class FaturaController extends Controller
{
    public function __construct(private FaturaService $faturaService) {}

    public function index(): JsonResponse
    {
        $faturaAtual = $this->faturaService->calcularFaturaAtual(auth()->user());
        return response()->json($faturaAtual);
    }

    public function projetada(): JsonResponse
    {
        $faturaFutura = $this->faturaService->calcularFaturaFutura(auth()->user());
        return response()->json($faturaFutura);
    }
}
```

```php
<?php
// app/Http/Controllers/Api/ProjecaoController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ProjecaoService;
use Illuminate\Http\JsonResponse;

class ProjecaoController extends Controller
{
    public function __construct(private ProjecaoService $projecaoService) {}

    public function __invoke(): JsonResponse
    {
        $meses = (int) request('meses', 6);
        $projecao = $this->projecaoService->projetar(auth()->user(), min($meses, 12));
        return response()->json($projecao);
    }
}
```

```php
<?php
// app/Http/Controllers/Api/CategoriaController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use Illuminate\Http\JsonResponse;

class CategoriaController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $categorias = Categoria::where(function ($q) {
            $q->whereNull('user_id')->orWhere('user_id', auth()->id());
        })->get();

        return response()->json($categorias);
    }
}
```

```php
<?php
// app/Http/Controllers/Api/AlertaController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AlertaService;
use Illuminate\Http\JsonResponse;

class AlertaController extends Controller
{
    public function __construct(private AlertaService $alertaService) {}

    public function __invoke(): JsonResponse
    {
        $alertas = $this->alertaService->verificar(auth()->user());
        return response()->json($alertas);
    }
}
```

- [ ] **Step 3: Update `routes/api.php`**

```php
<?php

use App\Http\Controllers\Api\AlertaController;
use App\Http\Controllers\Api\CategoriaController;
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
    Route::get('/faturas/projetada', [FaturaController::class, 'projetada']);

    Route::get('/projecao', ProjecaoController::class);

    Route::get('/categorias', CategoriaController::class);

    Route::get('/alertas', AlertaController::class);
});
```

- [ ] **Step 4: Create endpoint test**

```php
<?php

namespace Tests\Feature;

use App\Models\Conta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class TransacaoTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    public function test_criar_transacao_despesa(): void
    {
        $user = User::factory()->create();
        $conta = Conta::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->postJson('/api/transacoes', [
            'conta_id' => $conta->id,
            'tipo' => 'despesa',
            'valor' => 250.00,
            'descricao' => 'Restaurante',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('descricao', 'Restaurante');
    }

    public function test_simular_transacao(): void
    {
        $user = User::factory()->create();
        Conta::factory()->create(['user_id' => $user->id, 'saldo_atual' => 5000]);

        $response = $this->actingAs($user)->postJson('/api/transacoes/simular', [
            'tipo' => 'despesa',
            'valor' => 300.00,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['saldo_disponivel_simulado', 'disponivel_final_simulado']);
    }

    public function test_dashboard_retorna_dados(): void
    {
        $user = User::factory()->create();
        Conta::factory()->create(['user_id' => $user->id, 'saldo_atual' => 5000]);

        $response = $this->actingAs($user)->getJson('/api/dashboard');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'saldo_disponivel', 'limite_pessoal', 'faturas',
                'gastos_por_categoria', 'projecao', 'alertas', 'disponivel_final',
            ]);
    }

    public function test_nao_autenticado_recebe_401(): void
    {
        $response = $this->getJson('/api/dashboard');
        $response->assertStatus(401);
    }
}
```

- [ ] **Step 5: Run tests**

```bash
php artisan test --filter=TransacaoTest --env=testing
```

Expected: All tests pass

- [ ] **Step 6: Commit**

```bash
git add app/Http/Requests/ app/Http/Controllers/Api/ routes/api.php tests/Feature/TransacaoTest.php
git commit -m "feat: add API routes, controllers, and requests"
```

---

### Task 14: Filament Resources

**Files:**
- Create: `app/Filament/Resources/ContaResource.php`
- Create: `app/Filament/Resources/CartaoCreditoResource.php`
- Create: `app/Filament/Resources/CategoriaResource.php`
- Create: `app/Filament/Resources/TransacaoResource.php`
- Create: `app/Filament/Resources/ParcelaResource.php`
- Create: `app/Filament/Resources/LimiteMensalResource.php`
- Create: `app/Filament/Resources/OrcamentoResource.php`
- Create: `app/Filament/Resources/AlertaResource.php`
- Create: `app/Filament/Resources/UserResource.php`
- Modify: `app/Providers/Filament/AdminPanelProvider.php`

- [ ] **Step 1: Register panel and resources in `AdminPanelProvider.php`**

```php
<?php

namespace App\Providers\Filament;

use App\Filament\Resources\AlertaResource;
use App\Filament\Resources\CartaoCreditoResource;
use App\Filament\Resources\CategoriaResource;
use App\Filament\Resources\ContaResource;
use App\Filament\Resources\LimiteMensalResource;
use App\Filament\Resources\OrcamentoResource;
use App\Filament\Resources\ParcelaResource;
use App\Filament\Resources\TransacaoResource;
use App\Filament\Resources\UserResource;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->resources([
                UserResource::class,
                ContaResource::class,
                CartaoCreditoResource::class,
                CategoriaResource::class,
                TransacaoResource::class,
                ParcelaResource::class,
                LimiteMensalResource::class,
                OrcamentoResource::class,
                AlertaResource::class,
            ])
            ->navigationGroups([
                NavigationGroup::make('Cadastros'),
                NavigationGroup::make('Financeiro'),
                NavigationGroup::make('Configurações'),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
```

- [ ] **Step 2: Create `ContaResource.php`**

```php
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContaResource\Pages;
use App\Models\Conta;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ContaResource extends Resource
{
    protected static ?string $model = Conta::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Cadastros';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('nome')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('saldo_atual')
                    ->required()
                    ->numeric()
                    ->prefix('R$'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nome')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('saldo_atual')
                    ->money('BRL')
                    ->sortable()
                    ->badge()
                    ->color(fn (float $state): string => $state >= 0 ? 'success' : 'danger'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('user')
                    ->relationship('user', 'name'),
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
            'index' => Pages\ListContas::route('/'),
            'create' => Pages\CreateConta::route('/create'),
            'edit' => Pages\EditConta::route('/{record}/edit'),
        ];
    }
}
```

- [ ] **Step 3: Run Filament resource make commands for remaining resources**

```bash
php artisan make:filament-resource CartaoCredito --simple --generate
php artisan make:filament-resource Categoria --simple --generate
php artisan make:filament-resource Transacao --simple --generate
php artisan make:filament-resource Parcela --simple --generate
php artisan make:filament-resource LimiteMensal --simple --generate
php artisan make:filament-resource Orcamento --simple --generate
php artisan make:filament-resource Alerta --simple --generate
php artisan make:filament-resource User --simple --generate
```

- [ ] **Step 4: Verify Filament panel loads**

```bash
php artisan route:list | grep filament
```

Expected: Filament routes visible

- [ ] **Step 5: Commit**

```bash
git add app/Filament/ app/Providers/
git commit -m "feat: add Filament admin panel with all resources"
```

---

### Task 15: Factories and Seeders

**Files:**
- Create: `database/factories/ContaFactory.php`
- Create: `database/factories/CartaoCreditoFactory.php`
- Create: `database/factories/CategoriaFactory.php`
- Create: `database/factories/TransacaoFactory.php`
- Create: `database/factories/ParcelaFactory.php`
- Create: `database/factories/LimiteMensalFactory.php`
- Create: `database/seeders/CategoriaSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php`

- [ ] **Step 1: Create `ContaFactory.php`**

```php
<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nome' => fake()->randomElement(['Conta Corrente', 'Conta Poupança', 'Conta Salário']),
            'saldo_atual' => fake()->randomFloat(2, -1000, 10000),
        ];
    }
}
```

- [ ] **Step 2: Create `CartaoCreditoFactory.php`**

```php
<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CartaoCreditoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nome' => fake()->randomElement(['Nubank', 'Inter', 'Santander', 'C6 Bank']),
            'limite' => fake()->randomFloat(2, 1000, 20000),
            'dia_fechamento' => fake()->numberBetween(1, 28),
            'dia_vencimento' => fake()->numberBetween(5, 28),
        ];
    }
}
```

- [ ] **Step 3: Create `CategoriaFactory.php`**

```php
<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CategoriaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => null,
            'nome' => fake()->randomElement([
                'Alimentação', 'Transporte', 'Moradia', 'Saúde',
                'Lazer', 'Educação', 'Vestuário', 'Assinaturas',
            ]),
            'tipo' => 'despesa',
            'icone' => null,
        ];
    }
}
```

- [ ] **Step 4: Create `TransacaoFactory.php`**

```php
<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Conta;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TransacaoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'conta_id' => Conta::factory(),
            'cartao_id' => null,
            'tipo' => fake()->randomElement(['receita', 'despesa']),
            'valor' => fake()->randomFloat(2, 10, 5000),
            'data' => fake()->dateTimeBetween('-3 months', 'now'),
            'categoria_id' => Categoria::factory(),
            'descricao' => fake()->sentence(3),
            'status' => 'pago',
            'recorrente' => false,
        ];
    }
}
```

- [ ] **Step 5: Create `ParcelaFactory.php`**

```php
<?php

namespace Database\Factories;

use App\Models\Transacao;
use Illuminate\Database\Eloquent\Factories\Factory;

class ParcelaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'transacao_id' => Transacao::factory(),
            'numero_parcela' => 1,
            'total_parcelas' => 12,
            'valor' => fake()->randomFloat(2, 50, 500),
            'data_vencimento' => fake()->dateTimeBetween('now', '+1 year'),
        ];
    }
}
```

- [ ] **Step 6: Create `LimiteMensalFactory.php`**

```php
<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LimiteMensalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'mes_referencia' => now()->format('Y-m'),
            'valor_global' => fake()->randomFloat(2, 1000, 10000),
            'status' => 'ativo',
        ];
    }
}
```

- [ ] **Step 7: Create `CategoriaSeeder.php`**

```php
<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    private array $categorias = [
        ['nome' => 'Salário', 'tipo' => 'receita', 'icone' => '💰'],
        ['nome' => 'Freelance', 'tipo' => 'receita', 'icone' => '💼'],
        ['nome' => 'Investimentos', 'tipo' => 'receita', 'icone' => '📈'],
        ['nome' => 'Alimentação', 'tipo' => 'despesa', 'icone' => '🍽️'],
        ['nome' => 'Transporte', 'tipo' => 'despesa', 'icone' => '🚗'],
        ['nome' => 'Moradia', 'tipo' => 'despesa', 'icone' => '🏠'],
        ['nome' => 'Saúde', 'tipo' => 'despesa', 'icone' => '🏥'],
        ['nome' => 'Lazer', 'tipo' => 'despesa', 'icone' => '🎮'],
        ['nome' => 'Educação', 'tipo' => 'despesa', 'icone' => '📚'],
        ['nome' => 'Vestuário', 'tipo' => 'despesa', 'icone' => '👕'],
        ['nome' => 'Assinaturas', 'tipo' => 'despesa', 'icone' => '📺'],
        ['nome' => 'Cartão de Crédito', 'tipo' => 'despesa', 'icone' => '💳'],
        ['nome' => 'Impostos', 'tipo' => 'despesa', 'icone' => '📋'],
        ['nome' => 'Outros', 'tipo' => 'despesa', 'icone' => '📦'],
    ];

    public function run(): void
    {
        foreach ($this->categorias as $categoria) {
            Categoria::create($categoria);
        }
    }
}
```

- [ ] **Step 8: Update `DatabaseSeeder.php`**

```php
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CategoriaSeeder::class,
        ]);

        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@email.com',
            'password' => bcrypt('password'),
        ]);
    }
}
```

- [ ] **Step 9: Run seeders**

```bash
php artisan db:seed
```

Expected: Categories and admin user created

- [ ] **Step 10: Commit**

```bash
git add database/
git commit -m "feat: add factories, seeders, and initial data"
```

---

### Task 16: TransacaoObserver (Auto-recalculation trigger)

**Files:**
- Create: `app/Observers/TransacaoObserver.php`
- Modify: `app/Providers/AppServiceProvider.php`

- [ ] **Step 1: Create `TransacaoObserver.php`**

```php
<?php

namespace App\Observers;

use App\Models\Transacao;

class TransacaoObserver
{
    public function created(Transacao $transacao): void
    {
        if ($transacao->conta_id && $transacao->tipo->value === 'despesa' && $transacao->status->value === 'pago') {
            $transacao->conta->decrement('saldo_atual', $transacao->valor);
        }

        if ($transacao->conta_id && $transacao->tipo->value === 'receita' && $transacao->status->value === 'pago') {
            $transacao->conta->increment('saldo_atual', $transacao->valor);
        }
    }

    public function deleted(Transacao $transacao): void
    {
        if ($transacao->conta_id && $transacao->tipo->value === 'despesa') {
            $transacao->conta->increment('saldo_atual', $transacao->valor);
        }

        if ($transacao->conta_id && $transacao->tipo->value === 'receita') {
            $transacao->conta->decrement('saldo_atual', $transacao->valor);
        }
    }
}
```

- [ ] **Step 2: Register observer in `AppServiceProvider.php`**

```php
<?php

namespace App\Providers;

use App\Models\Transacao;
use App\Observers\TransacaoObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Transacao::observe(TransacaoObserver::class);
    }
}
```

- [ ] **Step 3: Commit**

```bash
git add app/Observers/ app/Providers/AppServiceProvider.php
git commit -m "feat: add TransacaoObserver for auto-update conta saldo"
```

---

### Task 17: Run Full Test Suite

**Files:** none (verification only)

- [ ] **Step 1: Run all tests**

```bash
php artisan test --env=testing
```

Expected: All tests pass

- [ ] **Step 2: Run static analysis if available**

```bash
composer require --dev larastan/larastan ^3.0
./vendor/bin/phpstan analyse app --level=5
```

Expected: No errors

- [ ] **Step 3: Verify Filament panel works**

```bash
php artisan route:list | grep admin
```

Expected: Admin routes are registered

- [ ] **Step 4: Verify API routes**

```bash
php artisan route:list --path=api
```

Expected: All API routes visible

- [ ] **Step 5: Commit**

```bash
git add .
git commit -m "chore: finalize project setup with tests passing"
```

---

## Summary

| # | Task | Arquivos | Status |
|---|---|---|---|
| 1 | Scaffold Laravel 13 + Filament 5.7 | Laravel project | Pendente |
| 2 | Enums | `app/Enums/*.php` | Pendente |
| 3 | Database Migrations | `database/migrations/*.php` | Pendente |
| 4 | Models with Relationships | `app/Models/*.php` | Pendente |
| 5 | DTOs | `app/DTOs/*.php` | Pendente |
| 6 | SaldoDisponivelService | Service + Test | Pendente |
| 7 | LimitePessoalService | Service + Test | Pendente |
| 8 | FaturaService | Service + Test | Pendente |
| 9 | ProjecaoService | Service + Test | Pendente |
| 10 | AlertaService | Service + Test | Pendente |
| 11 | DashboardService | Service + Test | Pendente |
| 12 | Actions (Criar + Simular) | Actions + Test | Pendente |
| 13 | API Routes + Controllers | Controllers + Routes + Test | Pendente |
| 14 | Filament Resources | Resources + Panel | Pendente |
| 15 | Factories + Seeders | Factories + Seeders | Pendente |
| 16 | TransacaoObserver | Observer + Provider | Pendente |
| 17 | Full Test Suite | Verificação | Pendente |
