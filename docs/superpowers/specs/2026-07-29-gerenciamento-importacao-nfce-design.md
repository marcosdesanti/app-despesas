# Gerenciamento de Importação NFC-e — Previews, Status e Auto-Import

**Data:** 29/07/2026
**Status:** Rascunho

## 1. Problema

- Não há visibilidade dos NFC-e previews pendentes — o usuário submete uma URL mas se sair da página perde o preview
- O fluxo atual exige confirmação manual para criar a Compra, gerando steps esquecidos
- Na tabela de Compras não é possível distinguir rapidamente uma compra importada via NFC-e de uma manual
- Não há botão para reprocessar previews com erro

## 2. Fluxo Novo (Auto-Import)

### 2.1 Estados do NfcePreview

| Status | Significado | Badge |
|---|---|---|
| `pending` | Recebido, aguardando fila | warning |
| `processing` | Job em execução | info |
| `completed` | Processado, Compra criada | success |
| `error` | Falha no processamento | danger |
| `expired` | Preview expirou sem conclusão | gray |

### 2.2 Sequência

```
Usuário submete URL
  → NfcePreview criado (status = pending)
  → FetchNfceXmlJob disparado
    → job inicia: status = processing
    → job extrai dados
    → job cria Compra via ConfirmarCompraService (automático, sem confirmação)
    → job marca preview: status = completed
  → Se erro: status = error, error_message preenchido
```

### 2.3 Mudanças no FetchNfceXmlJob

- Adicionar status `processing` no início do handle()
- No sucesso: chamar `ConfirmarCompraService::confirmar()` diretamente em vez de só atualizar preview
- Preview finaliza como `completed` (não `ready`/`used`)
- ConfirmarCompraService precisa aceitar ser chamado sem `$dados` (categories vazio)

### 2.4 ImportarNfce (página existente)

- Após submit, exibe loading com polling (wire:poll)
- Quando status = completed: redireciona para `CompraResource::edit` da compra recém-criada
- Quando status = error: exibe mensagem e botão "Tentar novamente"
- Quando status = processing: mantém loading (útil se usar queue async no futuro)

## 3. Página "Importações NFC-e"

Nova página Filament listando todos os NfcePreview.

### 3.1 Localização

- Menu `Compras` > "Importações NFC-e" (navigationSort = 0.5, entre Importar NFC-e e Compras)
- Slug: `importacoes-nfce`

### 3.2 Tabela

| Coluna | Fonte | Ordenável | Buscável |
|---|---|---|---|
| Chave acesso | `chave_acesso` | sim | sim |
| Estabelecimento | `estabelecimento_json->nome` | não | não |
| Itens | `count(itens_json)` | sim | não |
| Valor total | `valor_total` | sim | não |
| Status | badge colorido | sim | não |
| Data | `created_at` | sim | não |

**Cores dos badges:**
- pending → warning (amarelo)
- processing → info (azul)
- completed → success (verde)
- error → danger (vermelho)
- expired → gray

### 3.3 Ações

- **Processar** (pending/error): redispara FetchNfceXmlJob para o mesmo preview
- **Ver Compra** (completed): link para CompraResource edit da compra associada
- **Excluir** (qualquer status): deleta o preview

### 3.4 Filtros

- Status: multi-select com todos os status
- Período: created_at entre datas

## 4. CompraResource — Coluna e Filtro de Importação

### 4.1 Coluna "Importação"

- Se `chave_acesso_nfce` preenchido → badge **"NFC-e"** (success)
- Se `chave_acesso_nfce` nulo → badge **"Manual"** (gray)
- Título: "Tipo" ou "Origem"
- Ordenável por `chave_acesso_nfce` (not null primeiro, null depois)

### 4.2 Filtro "Origem"

- Radio filter com opções: Todas, Importadas NFC-e, Manuais
- WHERE chave_acesso_nfce IS NOT NULL / IS NULL

## 5. Modelos e Tabelas

### 5.1 NfcePreview

Sem migration nova — `status` já existe. Apenas adicionar `processing` e `completed` como valores válidos.

### 5.2 Compra

Sem migration nova — `chave_acesso_nfce` já existe.

## 6. Testes

- Testar job com auto-confirm (preview termina como `completed`, Compra criada)
- Testar job com erro (preview termina como `error`, Compra NÃO criada)
- Testar página de listagem de previews (render, actions, filtros)
- Testar coluna de origem na CompraResource

## 7. Fora de Escopo

- Reprocessamento de preview já completed (não faz sentido, compra já existe)
- Fila assíncrona (Redis/banco) — continua `QUEUE_CONNECTION=sync` por enquanto
- Notificações push/email sobre fim de processamento
