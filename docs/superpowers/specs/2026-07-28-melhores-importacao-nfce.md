# Melhorias na Importação NFC-e

## Problemas

1. **Nome Fantasia não importado** — campo existe na aba Emitente mas não é extraído
2. **Transação mostra ID no select** — `relationship('transacao', 'id')` deveria ser `'descricao'`
3. **Forma de pagamento vazia** — não extraída do HTML da NFC-e
4. **Total errado** — pega "Valor total R$ 274,55" (bruto) em vez de "Valor Total da Nota Fiscal R$ 273,48" (líquido)
5. **Falta relationship de produtos na Compra** — `hasManyThrough` de Compra → Produto via CompraItem
6. **EAN não extraído** — "Código EAN Comercial" existe no HTML dos produtos

## Solução

### Arquitetura
- **RS**: fluxo atual (GET → extrai XML do HTML → parseia XML)
- **SP**: novo fluxo de 2 requisições (GET → extrai viewstate → POST com `__EVENTTARGET=btnVisualizarAbas` → parseia HTML completo)

### Componentes

1. **NfceSpFetchService** — executa o POST com viewstate para obter a página "Consulta Completa"
   - `fetchComplete(string $url): string`

2. **NfceHtmlParserService** — atualizado para parsear a página completa:
   - Emitente: Razão Social, Nome Fantasia, CNPJ, Endereço (via `<label>`/`<span>` no `#Emitente`)
   - Itens: nome, qtd, unidade, valor unitário, valor total, EAN (via `.toggle` + `.toggable` no `#Prod`)
   - Total: "Valor Total da Nota Fiscal" (prioridade sobre "Valor total R$")
   - Pagamento: meio de pagamento ("Cartão de Crédito"), valor (via `#Formas de Pagamento`)

3. **NfceExtractorService** — tenta XML primeiro (RS), depois HTML resumida (fallback), depois HTML completa (SP via POST)

4. **FetchNfceXmlJob** — para SP, usa o fluxo de 2 requisições

### Mudanças no banco / modelos

- **Compra**: `forma_pagamento` já existe no `$fillable`
- **CompraModel**: adicionar `produtos()` hasManyThrough

### Mudanças no Filament

- **CompraResource**: `->relationship('transacao', 'descricao')` em vez de `'id'`

### Testes

- SP HTML fixture atualizado para a página completa
- Testes do parser SP com EAN, fantasia, pagamento, total corrigido
