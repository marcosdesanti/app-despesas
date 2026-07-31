# Módulo de Compras e Produtos — Importação NFC-e

**Data:** 28/07/2026 (atualizado 29/07/2026)
**Status:** Aprovado

Baseado no spec: `2026-07-28-modulo-compras-produtos-design.md`

---

## 1. Objetivo

Permitir que o usuário importe compras via QR Code da DANFE NFC-e (ou colando o link da SEFAZ), extraia produtos com EAN/nome, classifique por categoria de produto com regras automáticas, e opcionalmente vincule a despesas do fluxo de caixa.

---

## 2. Arquitetura

```
[Filament Wizard] → ImportarNfce page (step 1: cola URL/chave)
              ↓ cria NfcePreview (status: pending)
              ↓ dispatch FetchNfceXmlJob(userId, url, token)
        [Job] → NfceImportLogger::start()
              ↓ NfceExtractorService.extract(URL, $logger)
              │      ├── RS/outros: XML embutido no HTML → NfceParserService
              │      └── SP: POST btnVisualizarAbas → NfceHtmlParserService (completa, com EAN)
              │            └── fallback: tabResult → resumida (sem EAN)
              ↓ salva em nfce_previews (status: completed | error)
              ↓ NfceImportLogger registra response_data + log_lines
        [Wizard step 2] → wire:poll.2s verifica preview até completed/error
        [Wizard step 3] → usuário escolhe conta, data, categoria, parcelas
              ↓ wire:click finalizar
        FinalizarCompraService (DB::transaction)
          → cria/atualiza Estabelecimento
          → cria/atualiza Produtos (dedup por EAN → nome)
          → cria Compra + CompraItens + Transacao + Parcelas
          → marca preview como used
```

---

## 3. Fluxo de Importação

### 3.1 Estados do NfcePreview

| Status | Significado | Badge |
|---|---|---|
| `pending` | Recebido, aguardando job | warning |
| `processing` | Job em execução | warning |
| `completed` | Processado, aguardando confirmação | success |
| `error` | Falha no processamento | danger |
| `used` | Importação finalizada (compra criada) | gray |
| `expired` | Preview expirou sem conclusão | gray |

### 3.2 Wizard Filament (ImportarNfce)

Página `app/Filament/Pages/ImportarNfce.php` — wizard 3 passos com `Wizard::make()`:

1. **Importar** — TextInput `url` (link ou chave), Select `conta_id` (padrão), Select `categoria_id` (padrão). `afterValidation` chama `submit()`.
2. **Prévia** — `View::make('filament.pages.wizard-preview')`. O job roda em background (queue sync); a view usa `wire:poll.2s="verificarPreview"` para refrescar o preview até `completed`/`error`.
3. **Confirmar** — DatePicker `data_compra` (d/m/Y), Select `conta_id`, Select `categoria_id`, Select `numero_parcelas` (1-12). Botão custom `finalizar` via `submitAction` com `wire:click`.

Regras do wizard:
- `nextAction()` visível apenas se `!$this->preview || $this->preview->isCompleted()` (bloqueia avançar enquanto processando)
- `startOnStep()` NÃO usado — wizard sempre começa no step 0; `afterValidation` não lança `Halt`, então avança naturalmente ao step 2
- `submitAction` usa `wire:click="finalizar"` (não `type="submit"`)

### 3.3 FetchNfceXmlJob

`app/Jobs/FetchNfceXmlJob.php`:
1. Busca `NfcePreview` por token (retorna cedo se não existir)
2. Cria `NfceImportLogger::start(userId, url, token)` e registra "Iniciando processamento"
3. Marca preview como `processing`
4. Chama `NfceExtractorService::extract($url, $logger)`
5. Se `empty($dados['itens'])` → throw RuntimeException
6. Registra itens extraídos, salva preview como `completed` (estabelecimento_json, itens_json, valor_total, forma_pagamento, telefone)
7. `NfceImportLogger::setResponseData($dados)` + `finished('completed')`
8. Erro → preview `error` com `error_message`; logger registra erro e `finished('error', $msg)`

### 3.4 FinalizarCompraService

`app/Services/Compra/FinalizarCompraService.php` — recebe `(User, token, dados)`:

- Valida preview: existe, pertence ao usuário, `isCompleted()`, chave não já importada
- **Deduplica estabelecimento** por CNPJ (cria se novo, salva telefone se presente)
- **Deduplica produtos** por EAN (do usuário); se sem EAN, match por nome; cria se novo
- **Atualiza produto**: `ultimo_estabelecimento_id`, `ultimo_preco`, `ultima_compra_data`
- **Cria Compra** com `user_id`, `estabelecimento_id`, `conta_id`, `data_compra`, `valor_total`, `chave_acesso_nfce`, `status: confirmada`
- **Cria CompraItens** para cada item
- **Cria Transacao** (despesa, `descricao: "Compra NFC-e: {nome}"`) + **Parcelas** (1-12, última parcela ajustada para fechar o total)
- Mapa de forma de pagamento: Cartão→debito, Dinheiro→dinheiro, Pix→pix, Crédito→credito, Débito→debito
- Marca preview como `used`
- Tudo em `DB::transaction`

### 3.5 Compra Manual

`POST /api/compras` — criar compra preenchendo manualmente estabelecimento, itens e produtos. Mesmo fluxo de criação, sem preview.

---

## 4. Parsing NFC-e

### 4.1 Estratégia de Extração (`NfceExtractorService`)

A NFC-e pode vir em 3 formatos. O extrator tenta nesta ordem:

```
fetchUrl(URL)
  → tryExtractXml (RS/outros estados com XML embutido na página)
  → try btnVisualizarAbas POST (SP — página completa com EAN)
  → try tabResult (SP — página resumida sem EAN, fallback)
  → throw "Formato não reconhecido"
```

### 4.2 XML embutido (RS e demais estados)

Classe: `App\Services\Nfce\NfceParserService`

- Localiza `var xml = "base64..."` no HTML, decodifica, parseia com `SimpleXMLElement`
- Namespace: `http://www.portalfiscal.inf.br/nfe`
- Extrai:
  - **ide:** número da NF, data de emissão
  - **emit:** CNPJ, nome fantasia (`xFant`), endereço
  - **det[]:** sequência de produtos com **EAN (`cEAN`)**, nome (`xProd`), quantidade, valor unitário, valor total
  - **total/vNF:** valor total da nota
- `cEAN` vazio ou `"SEM GTIN"` → EAN = `null`
- Retorna array associativo padronizado

### 4.3 HTML da SEFAZ-SP (página completa com `btnVisualizarAbas`)

Estado de São Paulo exibe uma página ASP.NET WebForms com dois modos de visualização.

**Resumida (exibida inicialmente):**
- Contém `<table id="tabResult">` com dados básicos dos itens
- **Não contém** EAN/GTIN dos produtos — apenas código interno (`<span class="RCod">`)
- Parseada por `NfceHtmlParserService::extrairItensResumida()` como **fallback**

**Completa (após POST com `__EVENTTARGET=btnVisualizarAbas`):**
- Acionada via `NfceFetchService::fetchCompletaSp()`, que extrai `__VIEWSTATE`, `__EVENTVALIDATION`, `__VIEWSTATEGENERATOR` da página inicial e faz POST no mesmo formulário
- Retorna HTML completo com `<div id="Prod">` e `<table class="toggle">` por produto
- Parseada por `NfceHtmlParserService::extrairItensCompleta()`:
  - **EAN** extraído do label `"Código EAN Comercial"` → `<span>` adjacente
  - Valores `"SEM GTIN"` → EAN = `null`
  - Demais campos: nome, quantidade, unidade, valor unitário, valor total
- **O EAN só existe neste modo** — se o POST falhar ou retornar captcha/página de erro, o EAN fica como `null` (dados resumidos)
- O `NfceExtractorService` valida se o resultado parseado possui itens; se não (0 itens), cai no fallback resumida

Classes envolvidas:
- `App\Services\Nfce\NfceFetchService` — HTTP GET + POST com viewstate
- `App\Services\Nfce\NfceHtmlParserService` — parser DOM com `DOMDocument` + `DOMXPath`
- `App\Services\Nfce\NfceExtractorService` — orquestrador que decide o caminho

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

Tabela `nfce_previews` (schema atual — migrações 150309 + 202817 + 123100):

```php
Schema::create('nfce_previews', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->uuid('token')->unique();
    $table->json('estabelecimento_json')->nullable();
    $table->json('itens_json')->nullable();
    $table->string('chave_acesso', 44);
    $table->decimal('valor_total', 10, 2)->nullable();
    $table->string('forma_pagamento')->nullable();
    $table->timestamp('data_expiracao')->nullable();
    $table->string('status')->default('pending'); // pending | processing | completed | error | used | expired
    $table->text('error_message')->nullable();
    $table->timestamps();
    $table->index('token');
});
```

- TTL: 60 minutos no Filament (`now()->addHour()`), 30 minutos na API
- Após confirmar: status → `used`
- `isCompleted()`, `isProcessing()`, `isExpired()`, `isError()` no model
- Limpeza de registros antigos não implementada ainda (FilaImportacaoWidget / schedule)

## 8. API Endpoints

```
POST   /api/compras/preview-nfce           → dispatch FetchNfceXmlJob, retorna token (202)
GET    /api/compras/preview/{token}         → preview data (ou 404 se expirado/não encontrado)
POST   /api/compras/confirmar               → ConfirmarCompraService (fluxo API legado)
GET    /api/compras                         → listar compras (filtro por data/estabelecimento)
GET    /api/compras/{compra}                → detalhe com itens
POST   /api/compras                         → criar compra manual (sem NFC-e)
GET    /api/produtos                        → listar produtos do usuário (?q= busca)
GET    /api/estabelecimentos                → listar estabelecimentos
GET    /api/categorias-produto              → listar categorias de produto
GET    /api/regras-categorizacao            → listar regras do usuário
```

> Nota: o fluxo principal hoje é via Filament (ImportarNfce → FinalizarCompraService). A API é o fluxo legado (ConfirmarCompraService).

---

## 9. Filament Resources

- **CompraResource** — listagem de compras com filtro por estabelecimento/data, detalhe com itens
- **ProdutoResource** — CRUD de produtos com busca por EAN/nome, vínculo com categoria
- **EstabelecimentoResource** — CRUD com CNPJ, nome fiscal, endereço
- **CategoriaProdutoResource** — CRUD de categorias
- **RegraCategorizacaoResource** — CRUD (palavra-chave → categoria)
- **NfcePreviewResource** — listagem de importações (chave, estabelecimento, valor, status badge, filtro status, reprocessar em erro, excluir)
- **NfceImportLogResource** — logs de importação (ver spec `2026-07-29-importacao-nfce-logs-design.md`)

---

## 10. Estrutura de Arquivos

```
app/
├── Services/
│   ├── Nfce/
│   │   ├── NfceParserService.php          # XML parsing (RS)
│   │   ├── NfceExtractorService.php       # Orquestrador: decide XML vs HTML
│   │   ├── NfceHtmlParserService.php      # HTML parsing (resumida + completa)
│   │   ├── NfceFetchService.php           # HTTP GET + POST viewstate
│   │   ├── NfceImportLogger.php           # Log de importações (linhas + response_data)
│   │   ├── FinalizarCompraService.php     # (VER: está em Services/Compra/)
│   │   └── ConfirmarCompraService.php     # (legado, via API antiga)
│   └── Compra/
│       ├── CompraService.php              # buscarOuCriarEstabelecimento/Produto
│       └── FinalizarCompraService.php     # Confirmação transacional (wizard Filament)
├── Jobs/
│   └── FetchNfceXmlJob.php
├── Http/
│   ├── Controllers/Api/
│   │   └── CompraController.php
│   └── Requests/
│       ├── PreviewNfceRequest.php
│       └── ConfirmarCompraRequest.php
├── Filament/
│   ├── Pages/
│   │   └── ImportarNfce.php               # Wizard 3-passos (Importar → Prévia → Confirmar)
│   ├── Resources/
│   │   ├── CompraResource.php
│   │   ├── ProdutoResource.php
│   │   ├── EstabelecimentoResource.php
│   │   ├── CategoriaProdutoResource.php
│   │   ├── RegraCategorizacaoResource.php
│   │   ├── NfcePreviewResource.php
│   │   └── NfceImportLogResource.php
│   └── Widgets/
│       └── FilaImportacaoWidget.php
├── Models/
│   ├── Compra.php
│   ├── Produto.php
│   ├── NfcePreview.php
│   └── NfceImportLog.php
database/
├── migrations/
│   ├── 2026_07_28_150309_create_nfce_previews_table.php
│   ├── 2026_07_28_202817_make_nfce_previews_columns_nullable.php
│   ├── 2026_07_29_123100_add_forma_pagamento_to_nfce_previews.php
│   ├── 2026_07_29_130000_add_campos_to_compras_table.php
│   ├── 2026_07_29_130001_add_campos_to_estabelecimentos_table.php
│   ├── 2026_07_29_130002_add_campos_to_produtos_table.php
│   ├── 2026_07_29_130003_add_conta_id_remove_campos_to_compras_table.php
│   └── 2026_07_29_181121_create_nfce_import_logs_table.php
└── factories/
    ├── NfcePreviewFactory.php
    └── NfceImportLogFactory.php
```

### Migração `130003` (compras) — resumo

- **drop** `desconto`, `forma_pagamento`
- **add** `conta_id` (FK para contas)

Campos adicionados nas migrações `130000/130001/130002`:
- `compras`: `chave_acesso_nfce`, `status`, `transacao_id`
- `estabelecimentos`: `telefone`, `ultima_compra_data`
- `produtos`: `codigo_interno`, `categoria_produto_id`, `ultimo_estabelecimento_id`, `ultimo_preco`, `ultima_compra_data`

## 11. Testes

- `tests/Feature/Nfce/NfceParserServiceTest.php` — parsing de XML mockado
- `tests/Feature/Nfce/FetchNfceXmlJobTest.php` — job com HTTP fake (inclui teste SP captcha→fallback resumida)
- `tests/Feature/Nfce/NfceImportIntegrationTest.php` — fluxo completo preview → finalização
- `tests/Feature/Nfce/ConfirmarCompraServiceTest.php` — fluxo via API antiga
- `tests/Feature/CompraApiTest.php` — CRUD de compras via API
- `tests/Unit/NfceImportLoggerTest.php` — logger (start, info/warning/error, response_data, finished, reuso token)
- Fixtures: `tests/Fixtures/nfce.xml`, `nfce-sp.html`, `nfce-sp-completa.html`, `nfce-sp-completa2.html`

## 12. Problema Conhecido: EAN no SP

- A SEFAZ-SP bloqueia o POST do `btnVisualizarAbas` com **captcha** (a resposta do POST é uma página de erro/captcha sem dados)
- Resultado: a importação SP cai no fallback resumida → **EAN sempre `null`** para notas de SP
- Testado com URL real: 27 itens extraídos, mas todos `ean: null`
- A página resumida contém apenas código interno do produto (`<span class="RCod">`), não o EAN/GTIN
- **EAN funciona para RS/outros estados** (via XML embutido) e para SP se o captcha não for acionado
- Próximos passos possíveis: resolver captcha (não recomendado), buscar outra fonte de dados, ou aceitar EAN null
