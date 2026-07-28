# Módulo de Compras e Produtos — Design Document

**Data:** 28/07/2026
**Status:** Aprovado

---

## 1. Objetivo

Permitir que o usuário registre compras (importadas via NFC-e ou manuais), extraia produtos com EAN/nome, acompanhe preços por estabelecimento, e classifique despesas por produto para análise de gastos.

---

## 2. Arquitetura de Entidades

### 2.1 FluxoCaixa (renomeado da `Categoria` existente)

- **Finalidade:** Classificar transações financeiras (receitas/despesas do fluxo de caixa)
- Mantém estrutura atual (hierárquica, tipo receita/despesa)

### 2.2 CategoriaProduto

- **Finalidade:** Classificar produtos (ex: Alimentação, Bebidas, Limpeza, Higiene, Carnes)
- **Campos:** nome (único por usuário), ícone, cor
- Relacionamento: belongsToe:** Classificar transações financeiras (receitas/despesas