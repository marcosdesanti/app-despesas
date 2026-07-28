# Especificação do Sistema de Gestão Financeira Familiar

## Objetivo

Estender o sistema financeiro pessoal já implementado para suportar **gestão financeira familiar** com múltiplos membros, cada um com login próprio, contas e cartões mistos (compartilhados + individuais), hierarquia de categorias por grupo, e visibilidade controlada por função (admin vê tudo, membro vê apenas seus gastos).

## Regras de Negócio

### Estrutura Familiar

- Uma **família** agrupa múltiplos **usuários** (membros)
- Cada família tem um **admin** (criador) e **membros**
- O admin pode convidar/remover membros
- Cada membro tem login próprio (e-mail + senha)

### Contas e Cartões

- **Tipo familiar**: recurso compartilhado, visível a todos, usado por qualquer membro
- **Tipo individual**: recurso pessoal, visível apenas ao dono (admin pode ver)
- Contas e cartões têm um `tipo` (familiar | individual)
- Cartões familiares: cada transação é atribuída a um `membro_id`
- Cartões individuais: transações são automaticamente do dono

### Transações

- `user_id` = quem cadastrou a transação
- `membro_id` = para quem é o gasto (pode ser diferente do cadastrante)
- `tipo_gasto` = familiar | individual
- Transações familiares (ex: água, luz) não têm membro específico
- Transações individuais (ex: futebol, dança) são atribuídas a um membro

### Hierarquia de Categorias

Toda categoria pertence a um **grupo**:

| Grupo | Descrição | Exemplos |
|---|---|---|
| residencia | Gastos da casa | Água, Energia, Gás, Internet, Impostos, Condomínio |
| familia | Gastos coletivos | Supermercado, Açougue, Padaria, Farmácia |
| pessoal | Gastos individuais | (cada membro personaliza) |
| geral | Gastos diversos | Lanches, Restaurantes, Delivery, Lazer |

### Visibilidade

- **Admin**: vê todos os gastos de todos os membros + gastos familiares + resumo consolidado
- **Membro**: vê apenas seus próprios gastos + gastos familiares compartilhados
- Cada membro vê apenas suas contas/cartões individuais + os familiares

### Cálculo do Saldo Disponível

**Saldo da Família (admin):**
```
Saldo Familiar =
  Saldo de contas familiares
  + Saldo de contas individuais de todos
  + Receitas previstas de todos
  - Despesas fixas de todos
  - Fatura atual total (familiar + individual)
  - Faturas futuras (parcelas)
```

**Saldo do Membro:**
```
Saldo do Membro =
  Saldo de contas individuais do membro
  + Receitas previstas do membro
  - Despesas fixas do membro
  - Gastos individuais do membro no cartão
  - Parcelas futuras do membro
```

### Limite Pessoal

- **Limite familiar**: definido pelo admin, aplica a todos como teto máximo
- **Limite individual**: cada membro pode ter seu próprio teto (opcional)
- O saldo exibido é sempre o **menor** entre saldo disponível real e limite pessoal

### Fatura de Cartão de Crédito

Cada cartão tem `dia_fechamento` e `dia_vencimento`:
- **Cartão familiar**: fatura consolidada com rateio por membro
- **Cartão individual**: fatura privada do dono
- Cálculo da fatura atual baseado no ciclo de fechamento (já implementado)
- Fatura projetada considera parcelas futuras
- Admin vê todas as faturas; membro vê a sua

## Tecnologias

Mesmas do projeto base: Laravel 13, Filament 5.7, PostgreSQL, Sanctum

## Modelagem do Banco de Dados

### Novas Tabelas

**familias**
- id
- nome
- created_at

### Tabelas Alteradas

**users** (alterada)
- +familia_id (FK → familias, nullable)
- +funcao (admin | membro)

**contas** (alterada)
- +familia_id (FK → familias, nullable)
- user_id (agora nullable — null se for conta familiar)
- +tipo (familiar | individual)

**cartoes_credito** (alterada)
- +familia_id (FK → familias, nullable)
- user_id (agora nullable)
- +tipo (familiar | individual)

**transacoes** (alterada)
- +membro_id (FK → users, nullable)
- +tipo_gasto (familiar | individual)

**categorias** (alterada)
- +grupo (residencia | familia | pessoal | geral)

### Tabelas Existentes (mantidas sem alterações)

- parcelas
- limites_mensais
- limites_categoria
- orcamentos
- alertas

## Funcionalidades — Alterações

### 1. Gerenciamento de Família (NOVO)

**FamiliaService:**
- criarFamilia(User $admin, string $nome): Familia
- adicionarMembro(Familia $familia, string $email, string $funcao): User
- removerMembro(Familia $familia, User $membro): void
- listarMembros(Familia $familia): Collection
- obterDashboardFamiliar(User $admin): DashboardDTO

### 2. SaldoDisponivelService (MODIFICADO)

- `calcularFamilia(Familia $familia)` — novo método
  - Soma todas as contas (familiares + individuais de todos)
  - Soma receitas/despesas de todos os membros
  - Calcula faturas totais
- `calcular(User $user)` — mantido, agora considera:
  - Contas individuais do usuário
  - Proporção de contas familiares (opcional)

### 3. LimitePessoalService (MODIFICADO)

- `calcularFamilia(Familia $familia)` — novo método
  - Limite familiar global
  - Total de gastos de todos os membros
- `calcular(User $user)` — mantido, para limite individual

### 4. FaturaService (MODIFICADO)

- `calcularFaturaAtual(User $user)` — mantido para cartões individuais
- `calcularFaturaFamiliar(Familia $familia)` — novo
  - Soma todos os cartões familiares
  - Rateio por membro

### 5. DashboardService (MODIFICADO)

- `obterDados(User $user)` — mantido (dashboard pessoal)
- `obterDadosFamilia(Familia $familia)` — novo (dashboard admin)

### 6. AlertaService (MODIFICADO)

Novos alertas:
- Limite familiar próximo do fim
- Gasto de um membro muito acima da média
- Fatura familiar elevada

### 7. Categorias com Grupo

- Seeders e factories ajustados para incluir `grupo` nas categorias
- Filament resource de categorias com filtro por grupo
- API com filtro `?grupo=X`

## Dashboard

### Dashboard Admin

```
Saldo da Família: R$ X
Por Membro:
  - Você: R$ X limite pessoal
  - Esposa: R$ X limite pessoal
  - Filha: R$ X limite pessoal

Grupos de Gasto (mês):
  - Residência: R$ X
  - Família: R$ X
  - Pessoal: R$ X
  - Geral: R$ X

Fatura atual: R$ X (rateio por cartão)
Gastos por categoria + gráfico
Alertas ativos
```

### Dashboard Membro

```
Seu saldo disponível: R$ X
Seus gastos no mês: R$ X
Gastos compartilhados: R$ X
Sua fatura: R$ X
```

## API Endpoints — Novos/Alterados

```
GET  /api/familia/dashboard              → dashboard consolidado (admin)
GET  /api/familia/membros                → listar membros (admin)
POST /api/familia/membros                → convidar membro (admin)
DELETE /api/familia/membros/{id}         → remover membro (admin)

GET  /api/saldo-disponivel/familia       → saldo da família (admin)

GET  /api/limite-pessoal/familia         → limite da família (admin)

GET  /api/transacoes?membro_id=X         → filtrar por membro
GET  /api/transacoes?grupo=X             → filtrar por grupo de categoria

GET  /api/faturas                        → faturas do usuário logado
GET  /api/faturas/projetada              → parcelas futuras do usuário
GET  /api/familia/faturas                → todas as faturas (admin)
GET  /api/familia/faturas/projetada      → projeção consolidada (admin)
```

## Filament Resources — Novos

- **FamiliaResource** — CRUD de famílias
- UserResource modificado — incluir familia_id e funcao
- ContaResource modificado — incluir tipo e familia_id
- CartaoCreditoResource modificado — incluir tipo e familia_id
- CategoriaResource modificado — incluir campo grupo
- TransacaoResource modificado — incluir membro_id e tipo_gasto

## Não Escopo (YAGNI)

- Rateio automático de despesas (ex: dividir conta de luz entre membros)
- "Caixinhas" ou objetivos financeiros por membro
- Chat/notificações entre membros
- Aprovação de gastos (ex: filha precisa de aprovação do admin)

## Próximos Passos

1. Migrations para novas tabelas e alterações
2. Models atualizados
3. Services modificados/novos
4. Controllers e rotas
5. Filament Resources
6. Testes
7. Seeders atualizados
