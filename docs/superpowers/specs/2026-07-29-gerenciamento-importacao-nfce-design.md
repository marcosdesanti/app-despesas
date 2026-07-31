# Gerenciamento de Importação NFC-e — Previews, Status e Auto-Import

**Data:** 29/07/2026
**Status:** Parcialmente implementado (atualizado 29/07/2026)

> **Nota de estado atual:** O fluxo de **auto-import não foi implementado** — o job apenas extrai e salva o preview (`completed`); a Compra é criada manualmente via wizard (`FinalizarCompraService`). Implementado até aqui: NfcePreviewResource (seção 3), FilaImportacaoWidget (dashboard), reprocessamento de erros. Não implementado: auto-confirm do job, coluna/filtro "Origem" na CompraResource.

## 1. Problema

- Não há visibilidade dos NFC-e previews pendentes — o usuário submete uma URL mas se sair da página perde o preview
- O fluxo atual exige confirmação manual para criar a Compra, gerando steps esquecidos
- Na tabela de Compras não é possível distinguir rapidamente uma compra importada via NFC-e de uma manual
- Não há botão para reprocessar previews com erro

## 2. Fluxo (como está hoje)

### 2.1 Estados do NfcePreview

| Status | Significado | Badge |
|---|---|---|
| `pending` | Recebido, aguardando fila | warning |
| `processing` | Job em execução | warning |
| `completed` | Processado, aguardando confirmação manual | success |
| `error` | Falha no processamento | danger |
| `used` | Compra criada (finalizada) | gray |
| `expired` | Preview expirou sem conclusão | gray |

### 2.2 Sequência atual

```
Usuário submete URL (wizard ImportarNfce)
  → NfcePreview criado (status = pending)
  → FetchNfceXmlJob disparado (queue sync)
    → status = processing
    → NfceExtractorService.extract (XML | SP completa | SP resumida fallback)
    → NfceImportLog registra todo o processo
    → status = completed (preview salvo com dados)
  → Se erro: status = error, error_message preenchido
  → Usuário confirma no wizard → FinalizarCompraService cria a Compra
    → status = used
```

> **Não implementado:** o job NÃO cria Compra automaticamente. A Compra é criada no passo 3 do wizard por `FinalizarCompraService`.

### 2.3 Mudanças no FetchNfceXmlJob

- Adicionar status `processing` no início do handle() — **implementado**
- No sucesso: chamar `ConfirmarCompraService::confirmar()` diretamente em vez de só atualizar preview — **NÃO implementado** (criação manual via wizard)
- Preview finaliza como `completed` (não `ready`/`used`) — **implementado**
- ConfirmarCompraService precisa aceitar ser chamado sem `$dados` (categories vazio) — **N/A**

### 2.4 ImportarNfce (página existente)

- Após submit, exibe loading com polling (wire:poll) — **implementado** (ver preview step)
- Quando status = completed: redireciona para `CompraResource::edit` da compra recém-criada — **parcial** (redireciona após `finalizar`, não automaticamente)
- Quando status = error: exibe mensagem e botão "Tentar novamente" — **implementado** no preview step
- Quando status = processing: mantém loading (útil se usar queue async no futuro) — **implementado**

## 3. Página "Importações NFC-e"

Nova página Filament listando todos os NfcePreview — **implementado** como `NfcePreviewResource` (não uma Page).

### 3.1 Localização

- Menu `Compras` > "Importações" (`NfcePreviewResource`, navigationSort = 5)
- ModelLabel: "Importação", PluralModelLabel: "Importações"

### 3.2 Tabela

| Coluna | Fonte | Ordenável | Buscável |
|---|---|---|---|
| Chave | `chave_acesso` (limit 10) | sim | sim |
| Estabelecimento | `estabelecimento_json->nome` | não | sim |
| Valor | `valor_total` money BRL | sim | não |
| Status | badge colorido | sim | não |
| Data | `created_at` | sim | não |

**Cores dos badges:** pending/processing → warning, completed → success, error → danger, used/expired → gray.

### 3.3 Ações

- **Reprocessar** (somente `error`): zera `error_message`, seta `pending`, redispara `FetchNfceXmlJob` — **implementado**
- **Excluir** (qualquer status): deleta o preview — **implementado**

### 3.4 Filtros

- Status: SelectFilter com todos os status — **implementado**

## 3.5 Widget de Dashboard

`FilaImportacaoWidget` (`app/Filament/Widgets/`), auto-descoberto no dashboard — 4 stats:
- **Aguardando** (pending, gray)
- **Processando** (processing, warning)
- **Concluídas hoje** (completed onde `created_at` é hoje, success)
- **Com erro** (error, danger)

## 4. CompraResource — Coluna e Filtro de Importação

**Não implementado.** A CompraResource atual não tem coluna "Origem" nem filtro por importada/manual.

## 5. Modelos e Tabelas

### 5.1 NfcePreview

Sem migration nova — `status` já existe, valores: `pending | processing | completed | error | used | expired`. Helpers `isCompleted()`, `isProcessing()`, `isExpired()`, `isError()`. Campo `forma_pagamento` adicionado (migration 123100).

### 5.2 Compra

Sem migration nova — `chave_acesso_nfce` já existe.

## 6. Testes

- Testar job com auto-confirm (preview termina como `completed`, Compra criada) — **NÃO implementado**
- Testar job com erro (preview termina como `error`, Compra NÃO criada) — implementado em `FetchNfceXmlJobTest`
- Testar página de listagem de previews (render, actions, filtros) — **NÃO implementado**
- Testar coluna de origem na CompraResource — **NÃO implementado**

## 7. Fora de Escopo

- Reprocessamento de preview já completed (não faz sentido, compra já existe)
- Fila assíncrona (Redis/banco) — continua `QUEUE_CONNECTION=sync` por enquanto
- Notificações push/email sobre fim de processamento
