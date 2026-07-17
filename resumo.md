# PROMPT PROFISSIONAL — DESENVOLVIMENTO DE SISTEMA FINANCEIRO (LARAVEL + FILAMENT + API)

## 🎯 OBJETIVO DO PROJETO

Desenvolver uma aplicação completa de gestão financeira pessoal com foco em resolver o principal problema do usuário:

> “Saber exatamente quanto dinheiro está disponível para gastar em tempo real, evitando perda de controle financeiro, principalmente com uso de cartão de crédito.”

A aplicação deve ir além de sistemas tradicionais, entregando **controle financeiro inteligente**, com cálculo contínuo do saldo disponível e impacto imediato de qualquer despesa.

---

## 🧠 CONCEITO PRINCIPAL (REGRA DE NEGÓCIO)

A aplicação deve ter como base o seguinte cálculo central:

Saldo Disponível =
(Saldo atual das contas)

* (Receitas previstas)

- (Despesas fixas)
- (Faturas de cartão atuais e futuras)

### Regras obrigatórias:

* Toda despesa no cartão deve impactar imediatamente o saldo disponível
* O sistema deve evitar a ilusão de “limite do cartão = dinheiro disponível”
* O usuário deve sempre visualizar o impacto financeiro antes de registrar uma despesa

---

## 🏗️ TECNOLOGIAS OBRIGATÓRIAS

### Backend:

* Laravel 12+
* API RESTful
* Laravel Sanctum (autenticação)
* PostgreSQL (preferencial) ou MySQL

### Painel Administrativo:

* FilamentPHP (versão 3 ou superior, preferencialmente v5)
* CRUD completo via Resources

### Arquitetura:

* Services para regras de negócio
* Actions para operações específicas
* DTOs para organização de dados
* Enums para tipos fixos

---

## 🗄️ MODELAGEM DO BANCO DE DADOS

### Usuários

* id
* name
* email
* password

### Contas

* id
* user_id
* nome
* saldo_atual

### Cartões de Crédito

* id
* user_id
* nome
* limite
* dia_fechamento
* dia_vencimento

### Categorias

* id
* nome
* tipo (receita | despesa)

### Transações

* id
* user_id
* conta_id (nullable)
* cartao_id (nullable)
* tipo (receita | despesa)
* valor
* data
* categoria_id
* descricao
* status (pendente | pago)

### Parcelas

* id
* transacao_id
* numero_parcela
* total_parcelas
* valor
* data_vencimento

### Orçamentos (limite por categoria)

* id
* user_id
* categoria_id
* valor_limite
* mes_referencia

---

## ⚙️ FUNCIONALIDADES OBRIGATÓRIAS

### 1. Cálculo de Saldo Disponível (CORE DO SISTEMA)

* Implementar um Service dedicado (SaldoDisponivelService)
* Deve recalcular automaticamente a cada nova transação
* Deve considerar dados futuros (parcelas, despesas fixas)

---

### 2. Controle de Cartão de Crédito

* Lançamento de compras com parcelamento
* Geração automática de parcelas
* Organização por fatura mensal
* Cálculo de fatura atual e futura
* Impacto imediato no saldo disponível

---

### 3. Dashboard Inteligente (Filament)

Deve conter:

* Saldo atual
* Saldo disponível real
* Total da fatura atual
* Gastos por categoria (gráfico)
* Projeção financeira futura

---

### 4. Projeção Financeira

* Simulação de saldo futuro (próximos meses)
* Considerar:

  * parcelas
  * despesas fixas
  * receitas previstas

---

### 5. Orçamento Mensal

* Definição de limite por categoria
* Controle de consumo do orçamento
* Alertas ao atingir ou ultrapassar limite

---

### 6. Alertas Inteligentes

* Saldo disponível negativo
* Estouro de orçamento
* Fatura de cartão elevada

---

### 7. Simulação de Despesa (Diferencial)

Antes de salvar uma despesa, o sistema deve mostrar:

“Após essa despesa, seu saldo disponível será: R$ X”

---

## 🖥️ FILAMENT RESOURCES (OBRIGATÓRIO)

Criar Resources completos com:

* Listagem com filtros avançados
* Busca rápida
* Edição inline
* Indicadores visuais (badges)

Resources:

* Users
* Contas
* Cartões
* Transações
* Parcelas
* Categorias
* Orçamentos

---

## 🔌 API ENDPOINTS

Implementar endpoints como:

GET /dashboard
GET /saldo-disponivel
GET /transacoes
POST /transacoes
GET /faturas
GET /projecao

---

## 🧠 DIFERENCIAIS DO SISTEMA

O sistema deve superar aplicações tradicionais com:

1. Cálculo de saldo disponível em tempo real
2. Cartão tratado como gasto imediato
3. Visão consolidada (contas + cartão + futuro)
4. Simulação antes de gastar

---

## 📱 UX (EXPERIÊNCIA DO USUÁRIO)

Fluxo ideal:

1. Usuário acessa dashboard
2. Visualiza saldo disponível
3. Registra despesa
4. Sistema recalcula automaticamente
5. Exibe impacto imediato

---

## 📌 REQUISITOS FINAIS

* Código limpo e organizado (Clean Code)
* Uso de boas práticas Laravel
* Separação clara de responsabilidades
* Pronto para futura expansão (mobile app)
* Performance otimizada para cálculos financeiros

---

## 🎯 RESULTADO ESPERADO

Uma aplicação robusta, escalável e inteligente, capaz de fornecer ao usuário:

* Controle total das finanças
* Clareza sobre quanto pode gastar
* Prevenção de endividamento
* Gestão eficiente de cartão de crédito

---

FIM DO PROMPT
