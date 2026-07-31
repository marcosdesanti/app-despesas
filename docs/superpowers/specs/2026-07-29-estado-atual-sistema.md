# Estado Atual do Sistema — Contexto para Sessões Novas

**Data:** 29/07/2026

> Este spec é o **ponto de entrada** para qualquer sessão nova. Ele consolida o estado atual de implementação, decisões tomadas, problemas conhecidos e próximos passos. Leia este arquivo primeiro e depois os specs específicos listados abaixo.

---

## 1. Visão Geral

Aplicação Laravel 13 + Filament 5 (painel admin) + API. Sistema financeiro familiar (contas, cartões, transações, parcelas, faturas, orçamentos, alertas) + módulo de **Compras e Produtos com importação de NFC-e**.

- **Laravel:** 13.20.0
- **Filament:** 5.x (Schema API, `Wizard::make()`, `View::make()` para steps custom)
- **Queue:** `QUEUE_CONNECTION=sync` (jobs rodam inline, sem worker)
- **Banco:** sqlite (dev), tests em `:memory:`
- **Locale:** `pt_BR` (APP_LOCALE e APP_FAKER_LOCALE; `laravel-lang/common` instalado; lang/pt_BR publicado)

## 2. Índice de Specs Relevantes

| Spec | Conteúdo |
|---|---|
| `2026-07-28-importacao-nfce-design.md` | **Principal** — arquitetura completa de importação NFC-e |
| `2026-07-29-importacao-nfce-logs-design.md` | Logs de importação (NfceImportLog, logger, resource) |
| `2026-07-29-gerenciamento-importacao-nfce-design.md` | Previews, status, NfcePreviewResource (parcialmente implementado) |
| `2026-07-28-melhores-importacao-nfce.md` | Melhorias resolvidas no parser/extrator SP |
| `2026-07-28-modulo-compras-produtos-design.md` | Spec base do módulo de compras/produtos |
| `2026-07-17-sistema-financeiro-design.md` | Sistema financeiro (base) |
| `2026-07-23-melhoria-tipo-contas-design.md` | Tipos de conta |
| `2026-07-28-reorganizacao-menu-categorias-design.md` | Categorias (sistema/ativo) |

## 3. Fluxo de Importação NFC-e (implementado)

```
ImportarNfce (wizard Filament, 3 passos)
  ├── Passo 1 "Importar": cola URL → extrai chave 44 → cria NfcePreview (pending)
  │     → dispatch FetchNfceXmlJob(userId, url, token)
  ├── Passo 2 "Prévia": wire:poll.2s verifica preview até completed/error
  │     → job roda: NfceImportLogger::start → extract(url, logger) → preview completed
  └── Passo 3 "Confirmar": conta, data, categoria, parcelas → wire:click finalizar
        → FinalizarCompraService (transaction) → Compra + Itens + Transacao + Parcelas
        → preview → used
```

### Extração (`NfceExtractorService::extract($url, ?NfceImportLogger $logger = null)`)

Ordem de tentativa:
1. **XML embutido** (`var xml = "base64..."`) → `NfceParserService` (RS/outros, tem EAN)
2. **SP completa** (`btnVisualizarAbas` presente) → `fetchCompletaSp()` POST viewstate → `NfceHtmlParserService::extrairItensCompleta` (tem EAN) — valida `!empty($result['itens'])`, senão cai no fallback
3. **SP resumida** (`tabResult` presente) → `extrairItensResumida` (sem EAN, só código interno)
4. Senão → throw `'Formato de NFC-e não reconhecido.'`

### Problema conhecido (IMPORTANTE): captcha SP

- A SEFAZ-SP responde o POST `btnVisualizarAbas` com página de captcha/erro (sem itens)
- O extrator detecta 0 itens e usa o fallback resumida — **importação funciona mas EAN fica null para notas SP**
- Testado com URL real em 29/07: 27 itens, todos `ean: null`
- RS/outros estados: EAN ok via XML
- Ver spec principal seção 12

## 4. Logs de Importação

- Tabela `nfce_import_logs` (migration `2026_07_29_181121`)
- `NfceImportLogger` — start(userId, url, token), info/warning/error, setResponseData, finished
- `FetchNfceXmlJob` cria o logger e passa ao extractor
- `NfceImportLogResource` (Compras > Logs de Importação, read-only) com view de linhas + JSON retornado
- `NfceImportLogger` usa `firstOrCreate` por token (reuso em reprocessamento)

## 5. Mudanças Recentes (29/07)

- **Locale pt_BR** no `.env` + `laravel-lang/common` + lang publicado
- **NfceExtractorService**: prioridade `btnVisualizarAbas` sobre `tabResult`; valida itens do postback; logger opcional
- **FetchNfceXmlJob**: cria NfceImportLog, registra cada etapa, salva response_data
- **NfceImportLogResource** criado (view de linhas + JSON)
- **CompraResource**: `conta_id` select, seção de itens, `conta.nome` coluna, dates `d/m/Y`
- **Migration 130003**: drop `desconto`/`forma_pagamento`, add `conta_id` em compras
- **FinalizarCompraService** criado (fluxo wizard); `ConfirmarCompraService` legado (API)
- **CompraModel**: removed desconto/forma_pagamento do fillable, nova relação `conta()`

## 6. Testes

- **68 testes passando** (60 feature + 8 unit)
- `FetchNfceXmlJobTest`: XML embed, erro HTTP, XML inválido, SP captcha→fallback, SP postback→captcha→resumida
- `NfceImportIntegrationTest`: fluxo completo (preview → job → confirmar → compra usada)
- `NfceImportLoggerTest`: 8 testes do logger
- Rodar: `php artisan test`

## 7. Próximos Passos Possíveis

- Auto-import (job criar compra sem confirmação) — spec `2026-07-29-gerenciamento-importacao-nfce-design.md` seção 2.3
- Coluna/filtro "Origem" (NFC-e vs Manual) na CompraResource
- Resolver EAN SP (captcha) — problema aberto
- Limpeza de previews antigos (schedule)
- Testes para NfcePreviewResource (render/actions/filtros)
- Testes para FinalizarCompraService e NfceHtmlParserService

## 8. Convenções do Projeto

- **Filament 5**: `Filament\Schemas\Schema` (não `Forms\Form`), imports de `BackedEnum`/`UnitEnum` para propriedades de navigation
- **Resources**: auto-descobertas via `discoverResources` — basta criar a classe
- **Navigation groups**: Financeiro, Compras, Configurações
- **Labels**: português em todos os resources
- **Datas**: `->displayFormat('d/m/Y')` e `->date('d/m/Y')`
- **Regras de negócio** sempre em services (não nos controllers)
- **Tests**: Feature + Unit, sqlite in-memory, RefreshDatabase
