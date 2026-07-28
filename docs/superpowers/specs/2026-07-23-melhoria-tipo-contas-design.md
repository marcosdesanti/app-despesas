# Melhorias no Cadastro de Tipo de Contas

## Objetivo

Melhorar o cadastro de tipos de conta com três alterações: slug gerado automaticamente a partir do nome (mantendo edição manual), ícones menores no formulário, e adição de flag `ativo` para ativação/desativação de tipos.

## Alterações

### 1. Flag `ativo`

**Migration**: Nova migration `add_ativo_to_tipos_conta_table.php` adiciona coluna `boolean('ativo')->default(true)` após `permite_agrupamento`.

**Model** (`app/Models/TipoConta.php`):
- Adicionar `'ativo'` ao `$fillable`
- Adicionar `'ativo' => 'boolean'` ao `$casts`

**Formulário** (`app/Filament/Resources/TiposConta/TipoContaResource.php`):
- Adicionar `Toggle::make('ativo')->label('Ativo')->default(true)` após o campo `permite_agrupamento`

**Tabela**:
- Adicionar `IconColumn::make('ativo')->boolean()` entre as colunas `slug` e `descricao`

**Seeder**: sem alterações — o default `true` do banco cobre os registros existentes.

### 2. Ícones menores

No método `getIconesOpcoes()` em `TipoContaResource.php`, alterar o tamanho do SVG de `w-5 h-5` para `w-4 h-4`.

### 3. Slug automático

Manter o comportamento atual: gerado automaticamente via `afterStateUpdated` no campo `nome`, mas ainda editável manualmente.

## Arquivos alterados

| Arquivo | Tipo de alteração |
|---|---|
| `database/migrations/XXXX_XX_XX_XXXXXX_add_ativo_to_tipos_conta.php` | Nova migration |
| `app/Models/TipoConta.php` | Adicionar `ativo` ao `$fillable` e `$casts` |
| `app/Filament/Resources/TiposConta/TipoContaResource.php` | Adicionar campo `ativo` no form, coluna na tabela, reduzir tamanho dos ícones |

## Não alterado

- Seeder (default `true` do banco cobre os registros existentes)
- Comportamento do slug (mantido como está)
- Estrutura de navegação ou permissões
