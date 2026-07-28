# Módulo de Compras e Produtos — Importação NFC-e

**Data:** 28/07/2026
**Status:** Aprovado

Baseado no spec: `2026-07-28-modulo-compras-produtos-design.md`

---

## 1. Objetivo

Permitir que o usuário importe compras via QR Code da DANFE NFC-e (ou colando o link da SEFAZ), extraia produtos com EAN/nome, classifique por categoria de produto com regras automáticas, e opcionalmente vincule a despesas do fluxo de caixa.

---

## 2. Arquitetura

```
[App/Web] → POST /api/compras/preview-nfce (chave/URL)
              ↓ dispatch FetchNfceXmlJob
        [Job assíncrono] → baixa XML da SEFAZ, parseia
              ↓ salva em nfce_previews (status: ready)
        [App/Web] → GET /api/compras/preview/{token}
              ↓ mostra preview (estabelecimento, itens, valor)
        usuário confirma com conta/cartão + parcelas
              ↓
        POST /api/compras/confirmar (token + dados financeiros)
              ↓
        ConfirmarCompraService (DB::transaction)
          → cria/atualiza Estabelecimento
          → cria/atualiza Produtos (dedup por EAN → nome)
          → aplica regras de categorização
          → cria Compra + CompraItens
          → se vinculado: chama CriarTransacaoAction
          → marca preview como used
```

---

## 3. Fluxo de Importação

### 3.1 Preview (Passo 1)

- Usuário envia chave de acesso (44 dígitos) ou URL completa do QR Code
- Backend valida formato, dispatch `FetchNfceXmlJob`
- Job baixa XML da SEFAZ, faz parsing com `NfceParserService`
- Extrai: estabelecimento (CNPJ, nome fiscal, endereço), itens (EAN, nome em UPPERCASE, quantidade, valor unitário, valor total), valor total da nota
- Salva preview em `nfce_previews` com status `ready` e token UUID
- Frontend faz polling em `GET /api/compras/preview/{token}` até status `ready` ou `error`

### 3.2 Confirmação (Passo 2)

Usuário vê preview e decide:
- **Não vincular:** cria apenas Compra + Itens (sem transação financeira)
- **Vincular:** escolhe conta (à vista) ou cartão de crédito + parcelas

Ao confirmar, `ConfirmarCompraService` executa transacionalmente:
- Deduplica estabelecimento por CNPJ (cria se novo)
- Deduplica produtos por EAN; se sem EAN, match por nome ignorando case
- Aplica regras de categorização automática (palavra-chave → categoria_produto_id)
- Cria Compra + CompraItens
- Se vinculado: chama `CriarTransacaoAction` para gerar transação financeira
- Vincula `compra.transacao_id` com a transação criada
- Marca preview como `used`

### 3.3 Compra Manual

`POST /api/compras` — criar compra preenchendo manualmente estabelecimento, itens e produtos. Mesmo fluxo de criação, sem preview.

---

## 4. Parsing NFC-e

Classe: `App\Services\Nfce\NfceParserService`

- Recebe XML como string, parseia com `SimpleXMLElement`
- Namespace: `http://www.portalfiscal.inf.br/nfe`
- Extrai:
  - **ide:** número da NF, data de emissão
  - **emit:** CNPJ, nome fantasia (`xFant`), endereço
  - **det[]:** sequência de produtos com EAN (`cEAN`), nome (`xProd` — mantido em UPPERCASE como vem da NF), quantidade, valor unitário, valor total
  - **total/vNF:** valor total da nota
- Retorna `NfcePreviewDTO`

---

## 5. Regras de Categorização

- Tabela `regras_categorizacao` já existe: `user_id`, `palavra_chave`, `categoria_produto_id`
- Ao importar, para cada produto:
  1. Normaliza nome do produto (lowercase, sem acentos) para buscar match
  2. Busca regra onde `palavra_chave` está contida no nome
  3. Se múltiplos matches, usa o de maior tamanho (mais específica)
  4. Se sem match, produto fica sem categoria (`categoria_produto_id = null`)
- No preview, usuário pode ajustar categoria manualmente antes de confirmar
- Filament Resource `RegraCategorizacaoResource` para CRUD de regras

---

## 6. Conexão Financeira

- Preview mostra opção "Vincular como despesa"
- Se vinculado: `CriarTransacaoAction` recebe dados (conta_id ou cartao_id + parcelas)
- Transação criada com:
  - `tipo`: despesa
  - `valor`: valor_total da compra
  - `descricao`: "Compra - {nome_estabelecimento}"
  - `data`: data_compra
  - `conta_id` ou `cartao_id`: conforme escolha do usuário
- Se parcelado no cartão: gera Parcelas normalmente via CriarTransacaoAction
- Compra fica com `transacao_id` preenchido

---

## 7. Preview Temporário

Tabela `nfce_previews`:

```php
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
    $table->index('token');
});
```

- TTL: 30 minutos (`data_expiracao = now() + 30min`)
- Após confirmar: status → `used`
- Ao expirar (via schedule): status → `expired`
- Schedule diário deleta registros `used` ou `expired` há mais de 24h

---

## 8. API Endpoints

```
POST   /api/compras/preview-nfce           → dispatch FetchNfceXmlJob, retorna token
GET    /api/compras/preview/{token}         → preview data (ou 404 se expirado/não encontrado)
POST   /api/compras/confirmar               → ConfirmarCompraService
GET    /api/compras                         → listar compras (filtro por data/estabelecimento)
GET    /api/compras/{compra}                → detalhe com itens
POST   /api/compras                         → criar compra manual (sem NFC-e)
GET    /api/produtos                        → listar produtos do usuário (?q= busca)
GET    /api/estabelecimentos                → listar estabelecimentos
GET    /api/categorias-produto              → listar categorias de produto
GET    /api/regras-categorizacao            → listar regras do usuário
```

---

## 9. Filament Resources

- **CompraResource** — listagem de compras com filtro por estabelecimento/data, detalhe com itens
- **ProdutoResource** — CRUD de produtos com busca por EAN/nome, vínculo com categoria
- **EstabelecimentoResource** — CRUD com CNPJ, nome fiscal, endereço
- **CategoriaProdutoResource** — CRUD de categorias
- **RegraCategorizacaoResource** — CRUD (palavra-chave → categoria)

---

## 10. Estrutura de Arquivos

```
app/
├── Services/
│   ├── Nfce/
│   │   ├── NfceParserService.php
│   │   ├── NfceFetchService.php
│   │   └── ConfirmarCompraService.php
│   └── Compra/
│       └── CompraService.php
├── Jobs/
│   └── FetchNfceXmlJob.php
├── Http/
│   ├── Controllers/Api/
│   │   └── CompraController.php
│   └── Requests/
│       ├── PreviewNfceRequest.php
│       └── ConfirmarCompraRequest.php
├── Filament/Resources/
│   ├── CompraResource.php
│   ├── ProdutoResource.php
│   ├── EstabelecimentoResource.php
│   ├── CategoriaProdutoResource.php
│   └── RegraCategorizacaoResource.php
├── Models/
│   └── NfcePreview.php
database/
├── migrations/
│   └── 2026_07_28_150309_create_nfce_previews_table.php
└── factories/
    └── NfcePreviewFactory.php
```

## 11. Testes

- `tests/Feature/Nfce/NfceParserServiceTest.php` — parsing de XML mockado
- `tests/Feature/Nfce/FetchNfceXmlJobTest.php` — job com HTTP fake
- `tests/Feature/Nfce/ConfirmarCompraServiceTest.php` — fluxo completo preview → confirmação
- `tests/Feature/CompraTest.php` — CRUD de compras manuais
- `tests/Feature/ProdutoTest.php` — CRUD de produtos, deduplicação por EAN
- `tests/Feature/RegraCategorizacaoTest.php` — regras com múltiplos matches
- Teste real: importar XML de NFC-e baixado da SEFAZ como fixture (`tests/Fixtures/nfce.xml`)
