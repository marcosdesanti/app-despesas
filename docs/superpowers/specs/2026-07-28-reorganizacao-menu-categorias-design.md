# Reorganização do Menu, Categorias de Produto e Importação NFC-e

## Global Constraints

- **Filament 5+ sempre.** Toda implementação usa a versão 5 ou superior. Consequências diretas: `Schema` substitui `Form` em assinaturas de método, actions ficam em `Filament\Actions\*`, propriedades de navegação exigem tipos `string|BackedEnum|null` (com `use BackedEnum`) e `string|UnitEnum|null` (com `use UnitEnum`), `$view` em páginas não é estática.

## 1. NFC-e Import via Link (Filament)

Criar uma página Filament no grupo "Compras" para importar NFC-e via URL.

**Fluxo:**
- Usuário cola URL da NFC-e (`https://www.sefaz.rs.gov.br/NFCE/NFCE-COM.aspx?p={44-chars}`)
- Sistema extrai a chave de 44 dígitos do parâmetro `p`
- Chama a API existente (`POST /api/compras/preview-nfce`) via request HTTP interno ou duplica lógica
- Mostra loading enquanto o job processa (polling do preview)
- Exibe resultado: estabelecimento + itens
- Botão "Confirmar" → chama `POST /api/compras/confirmar` → redireciona pra Compra criada

**Arquivos:**
- Nova página: `app/Filament/Resources/Compras/Pages/ImportarNfce.php`
- Reusa `NfceFetchService`, `NfceParserService`, `ConfirmarCompraService` diretamente (não via HTTP)
- Usa componentes Livewire existentes (Filament Actions, Forms)
- Fluxo na página: cola URL → extrai chave → chama `FetchNfceXmlJob::dispatch()` → polling via `$refresh` → exibe preview → confirma

## 2. CategoriaProduto: Flags Sistema e Ativo

### Migration
- Add `sistema` (boolean, default false) à tabela `categorias_produto`
- Add `ativo` (boolean, default true) à tabela `categorias_produto`

### Model
- Add `sistema` e `ativo` ao `$fillable`
- Boot events: bloquear `delete` se `sistema=true`
- Escopo `ativo()` para filtrar apenas ativas

### Resource CategoriaProduto
- Esconder DeleteAction se `sistema=true`
- Exibir campos `ativo` (toggle) e `sistema` (readonly após criação)
- `sistema` só pode ser alterado via seed/db direto

### Seed `CategoriaProdutoSeeder`
- "Geral" (`sistema=true`) — não pode excluir, só alterar nome
- 10 categorias básicas (`sistema=false`, `ativo=true`):
  - Alimentos, Bebidas, Limpeza, Higiene Pessoal, Hortifrúti, Carnes, Laticínios, Padaria, Bazar, Congelados
- Associar ao usuário admin (primeiro user)

## 3. Menu "Compras"

Agrupar no sidebar com `$navigationGroup = 'Compras'`:

| Recurso | Navigation Group |
|---|---|
| Importar NFC-e | Compras |
| Compras | Compras |
| Estabelecimentos | Compras |
| Produtos | Compras |
| Categorias de Produto | Compras |
| Regras de Categorização | Compras |

Ordenação sugerida: Importar NFC-e (0), Compras (1), Estabelecimentos (2), Produtos (3), Categorias de Produto (4), Regras (5)

## 4. RegraCategorizacao

- Add hint text no formulário: *"Ao importar uma NFC-e, o sistema compara automaticamente o nome de cada item com estas palavras-chave para classificar o produto na categoria correspondente."*
- Garantir que o botão "Nova Regra" apareça na página de listagem (CreateAction)

## 5. Renomear Categorias → Plano de Contas

### Model Categoria
- Alterar `$modelLabel` via Resource ou `getLabel()` no model
- Singular: "Plano de Conta", Plural: "Planos de Conta" (ou "Plano de Contas" invariável)

### Menu Reorganization

**Financeiro** (primeiro grupo):
| Recurso | Ordem |
|---|---|
| Plano de Contas | 0 |
| Transações | 1 |
| Contas | 2 |
| Cartões de Crédito | 3 |
| Faturas | 4 |
| Parcelas | 5 |
| Orçamentos | 6 |
| Limites Mensais | 7 |
| Alertas | 8 |

**Compras** (segundo grupo):
| Recurso | Ordem |
|---|---|
| Importar NFC-e | 0 |
| Compras | 1 |
| Estabelecimentos | 2 |
| Produtos | 3 |
| Categorias de Produto | 4 |
| Regras de Categorização | 5 |

**Configurações** (terceiro grupo):
| Recurso | Ordem |
|---|---|
| Tipos de Categoria | 0 |
| Tipos de Conta | 1 |
| Usuários | 2 |

### Navigation Groups registration
Registrar explicitamente no `AdminPanelProvider`:
```php
->navigationGroups([
    'Financeiro',
    'Compras',
    'Configurações',
])
```

Garantir ordem dos grupos (Financeiro primeiro, depois Compras, depois Configurações).
