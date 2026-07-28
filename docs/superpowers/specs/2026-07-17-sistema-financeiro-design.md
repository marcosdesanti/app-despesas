# Especificação do Sistema de Gestão Financeira Pessoal

## Objetivo

Sistema completo de gestão financeira pessoal que resolve o problema central: **saber exatamente quanto dinheiro está disponível para gastar em tempo real**, combinando cálculo automático do saldo disponível com limites pessoais definidos pelo usuário.

## Regras de Negócio

### Cálculo do Saldo Disponível

Duas camadas operam em paralelo:

**1. Saldo Disponível Real (cálculo automático):**

```
Saldo Disponível Real =
  Saldo atual das contas
  + Receitas previstas (mês corrente)
  - Despesas fixas
  - Fatura atual do cartão
  - Faturas futuras (parcelas já contratadas)
  - Despesas futuras já cadastradas
```

**2. Limite Disponível Pessoal (definido pelo usuário):**

```
Limite Disponível Pessoal =
  Limite global definido para o mês
  - Total de despesas já registradas no mês
```

**Valor a exibir como "disponível para gastar":**

```
Disponível Final = min(Saldo Disponível Real, Limite Disponível Pessoal)
```

Se qualquer um dos dois for negativo, o saldo final é negativo.

### Regras Obrigatórias

1. Toda despesa no cartão impacta imediatamente o saldo disponível
2. O sistema nunca trata "limite do cartão" como dinheiro disponível
3. O usuário sempre visualiza o impacto financeiro antes de registrar uma despesa
4. O usuário pode definir um limite global mensal e/ou limites por categoria
5. O sistema sempre mostra o menor valor entre o cálculo automático e o limite pessoal

## Tecnologias

### Backend
- Laravel 13
- API RESTful com Laravel Sanctum
- PostgreSQL

### Painel Administrativo
- FilamentPHP v5.7+ (última versão)

### Frontend Mobile
- PWA (Progressive Web App) inicial
- API REST preparada para app nativo futuro

### Arquitetura
- Services para regras de negócio (SaldoDisponivelService, LimitePessoalService)
- Actions para operações específicas
- DTOs para organização de dados
- Enums para tipos fixos

## Modelagem do Banco de Dados

### Usuários
- id
- name
- email
- password

### Contas
- id
- user_id
- nome
- saldo_atual

### Cartões de Crédito
- id
- user_id
- nome
- limite
- dia_fechamento
- dia_vencimento

### Categorias
- id
- user_id (nullable — se null, é categoria padrão do sistema)
- nome
- tipo (receita | despesa)
- icone (nullable)

### Transações
- id
- user_id
- conta_id (nullable)
- cartao_id (nullable)
- tipo (receita | despesa)
- valor
- data
- categoria_id
- descricao
- status (pendente | pago)
- recorrente (boolean, default false)

### Parcelas
- id
- transacao_id
- numero_parcela
- total_parcelas
- valor
- data_vencimento

### Limites Mensais (novo)
- id
- user_id
- mes_referencia (YYYY-MM)
- valor_global (limite total para o mês)
- Status (ativo | inativo)

### Limites por Categoria (novo)
- id
- limite_mensal_id
- categoria_id
- valor_limite

### Limite por Cartão (novo)
- id
- limite_mensal_id
- cartao_id
- valor_limite

### Orçamentos (substituído por Limites Mensais + Limites por Categoria acima)
- (Tabela mantida apenas para compatibilidade com dados existentes)
- id
- user_id
- categoria_id
- valor_limite
- mes_referencia

### Alertas (novo)
- id
- user_id
- tipo (enum: limite_proximo, saldo_negativo, fatura_elevada, orcamento_estourado, categoria_excessiva)
- ativo (boolean)
- config (JSON — limites de disparo, ex: porcentagem para alerta)

## Funcionalidades

### 1. Saldo Disponível e Limite Pessoal (CORE)

**SaldoDisponivelService:**
- Recalcula automaticamente a cada nova transação
- Considera dados futuros (parcelas, despesas fixas, faturas)
- Retorna saldo disponível real

**LimitePessoalService:**
- Gerencia o limite global definido pelo usuário
- Calcula consumo atual (total de despesas do mês)
- Retorna saldo restante do limite pessoal
- Integra com SaldoDisponivelService para exibir o menor valor

Regras:
- Limite global pode ser alterado a qualquer momento
- Ao alterar, recalcula o disponível
- Limites por categoria são opcionais e complementam o global
- Limite por cartão de crédito também é opcional

### 2. Controle de Cartão de Crédito

- Lançamento de compras avulso e parcelado
- Geração automática de parcelas
- Organização por fatura mensal
- Cálculo de fatura atual e futura
- Impacto imediato no saldo disponível
- Resumo por cartão: limite total, usado, disponível
- Ao parcelar: mostrar "Essa compra compromete R$ X/mês pelos próximos N meses"

### 3. Dashboard Inteligente

Layout em cards:

**Card 1 — Limite Pessoal**
- Limite global definido
- Total gasto no mês
- Saldo restante (barra de progresso)

**Card 2 — Saldo Disponível**
- Saldo disponível real (calculado)
- Saldo final = min(limite pessoal restante, saldo real)
- Indicador visual: verde (ok), amarelo (atenção), vermelho (crítico)

**Card 3 — Faturas**
- Fatura atual (valor e data de vencimento)
- Fatura futura (valor projetado)
- Total comprometido em parcelas futuras

**Card 4 — Gastos por Categoria**
- Gráfico de pizza ou barras
- Top 5 categorias com maior gasto

**Card 5 — Projeção Financeira**
- Simulação de saldo futuro (próximos meses)
- Considera parcelas, despesas fixas, receitas previstas

**Card 6 — Alertas**
- Alertas ativos do mês

### 4. Orçamento Mensal

- Orçamento global: limite único para o mês
- Orçamento por categoria: limite específico por categoria
- Orçamento por cartão: limite específico por cartão
- Acompanhamento em tempo real
- Barra de progresso para cada orçamento

### 5. Projeção Financeira

- Simulação de saldo futuro (próximos 1-6 meses)
- Considera:
  - Parcelas ativas
  - Despesas fixas recorrentes
  - Receitas previstas
  - Faturas futuras

### 6. Simulação de Despesa (Diferencial)

Antes de salvar, o sistema mostra:
- "Após essa despesa, seu saldo disponível será: R$ X"
- "Seu limite pessoal restante será: R$ Y"
- Alerta se a despesa estourar o limite

### 7. Alertas Inteligentes

Tipos de alerta:
- Saldo disponível negativo
- Limite pessoal próximo do fim (80%, 90%, 100% configurável)
- Estouro de orçamento (global, categoria ou cartão)
- Fatura de cartão elevada (> 30% da receita)
- Gasto por categoria excessivo (ex: lazer > 30% do total)
- Fatura futura projetada alta

Configuração: cada alerta pode ser ativado/desativado e ter parâmetros ajustáveis.

## Filament Resources

### Resources Obrigatórios
- Users
- Contas
- Cartões de Crédito
- Transações
- Parcelas
- Categorias
- Orçamentos
- **Limites Mensais** (novo)
- **Alertas** (novo)

Cada Resource deve ter:
- Listagem com filtros avançados
- Busca rápida
- Edição inline
- Indicadores visuais (badges)

## API Endpoints

```
GET    /api/dashboard                    → dados consolidados do dashboard
GET    /api/saldo-disponivel             → saldo disponível real
GET    /api/limite-pessoal               → limite pessoal + consumo + restante
GET    /api/transacoes                   → listar transações
POST   /api/transacoes                   → criar transação
POST   /api/transacoes/simular           → simular impacto sem salvar (novo)
GET    /api/transacoes/{id}              → detalhe da transação
GET    /api/faturas                      → faturas atuais
GET    /api/faturas/projetada            → fatura com parcelas futuras (novo)
GET    /api/projecao                     → projeção financeira
GET    /api/categorias                   → listar categorias
GET    /api/orcamentos                   → orçamentos do mês
GET    /api/limites-mensais              → limites definidos
POST   /api/limites-mensais              → definir/atualizar limite global
GET    /api/alertas                      → alertas ativos
```

## UX / Fluxo do Usuário

### Fluxo Principal (Mobile-first)

1. Usuário abre o app (web ou mobile)
2. Visualiza imediatamente o **disponível para gastar** (destaque principal)
3. Vê o progresso do limite pessoal + saldo real
4. Registra despesa (máximo 3 toques/cliques)
5. Sistema pergunta: "Débito ou crédito? Quantas parcelas?"
6. Mostra impacto imediato: "Após essa despesa, restam R$ X"
7. Confirma e volta ao dashboard atualizado

### Registro Rápido

- Botão flutuante "+" para registrar despesa
- Campo de valor já destacado
- Últimas categorias usadas como sugestão
- Autocomplete de descrição baseado em histórico

## Diferenciais do Sistema

1. **Limite pessoal + cálculo automático combinados** (diferencial principal)
2. Saldo disponível em tempo real
3. Cartão tratado como gasto imediato
4. Visão consolidada (contas + cartão + futuro)
5. Simulação antes de gastar
6. Limite por cartão de crédito individual
7. Projeção de parcelas futuras
8. PWA com API preparada para mobile nativo

## Não Escopo (YAGNI)

- Integração bancária via Open Finance (futuro)
- Sincronização automática com bancos (futuro)
- Controle de investimentos
- Gestão de metas financeiras (objetivos)
- Pagamento de contas dentro do sistema
- Suporte multi-usuário/contas compartilhadas

## Próximos Passos

1. Implementar backend (Laravel + Filament)
2. Implementar API REST
3. Implementar PWA (frontend web/mobile)
4. Testes
5. Deploy

---

## Especificação de Implementação

### Módulo 1: Autenticação
- Sanctum + login via email/senha
- Middleware de autenticação para todas as rotas
- Filament auth integrado

### Módulo 2: Cadastros Base
- CRUD de Contas
- CRUD de Cartões de Crédito
- CRUD de Categorias

### Módulo 3: Transações e Parcelas
- CRUD de Transações
- Geração automática de parcelas
- Cálculo de impacto imediato no saldo

### Módulo 4: Limites Pessoais
- CRUD de Limites Mensais (global, por categoria, por cartão)
- Cálculo de consumo
- Integração com saldo disponível

### Módulo 5: Dashboard
- Service consolidado para dados do dashboard
- Widgets Filament
- Endpoints de dashboard

### Módulo 6: Alertas
- Sistema de verificação de alertas
- Notificações no sistema
- Configuração por usuário

### Módulo 7: API REST
- Endpoints conforme especificação
- Documentação (Scribe ou similar)
- Rate limiting

### Módulo 8: PWA
- Frontend web responsivo
- Service worker para funcionamento offline básico
- Notificações push

## Ordem de Implementação Recomendada

1. Autenticação + Cadastros Base
2. Transações e Parcelas
3. Cálculo de Saldo Disponível
4. Limites Pessoais
5. Dashboard
6. Alertas
7. API REST
8. PWA
