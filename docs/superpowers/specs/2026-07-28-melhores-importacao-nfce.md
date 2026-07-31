# Melhorias na Importação NFC-e

**Status:** Resolvido (atualizado 29/07/2026)

## Problemas

1. **Nome Fantasia não importado** — campo existe na aba Emitente mas não é extraído → **resolvido** (`extrairEstabelecimentoCompleta`)
2. **Transação mostra ID no select** — `relationship('transacao', 'id')` deveria ser `'descricao'` → **resolvido** (estabelecimento/transacao/produto selects usam `->options(pluck())` em vez de `->relationship()`)
3. **Forma de pagamento vazia** — não extraída do HTML da NFC-e → **resolvido** (extraída da resumida e completa)
4. **Total errado** — pega "Valor total R$ 274,55" (bruto) em vez de "Valor Total da Nota Fiscal R$ 273,48" (líquido) → **resolvido**
5. **Falta relationship de produtos na Compra** — `hasManyThrough` de Compra → Produto via CompraItem → **resolvido** (`Compra::produtos()` via itens)
6. **EAN não extraído** — "Código EAN Comercial" existe no HTML dos produtos → **parcial**: extraído na página completa, mas a SEFAZ-SP responde captcha no POST `btnVisualizarAbas`, então o fallback resumida deixa EAN null para notas SP (ver nota ao final)

## Solução

### Arquitetura

- **RS**: fluxo atual (GET → extrai XML do HTML → parseia XML)
- **SP**: novo fluxo de 2 requisições (GET → extrai viewstate → POST com `__EVENTTARGET=btnVisualizarAbas` → parseia HTML completo)

### Componentes

1. **NfceSpFetchService** — executa o POST com viewstate para obter a página "Consulta Completa"
   - `fetchComplete(string $url): string`
   - **Implementado como `NfceFetchService::fetchCompletaSp()`** (postback com `__VIEWSTATE`, `__EVENTVALIDATION`, `__VIEWSTATEGENERATOR`, `__EVENTTARGET=btnVisualizarAbas`)

2. **NfceHtmlParserService** — atualizado para parsear a página completa:
   - Emitente: Razão Social, Nome Fantasia, CNPJ, Endereço (via `<label>`/`<span>` no `#Emitente`)
   - Itens: nome, qtd, unidade, valor unitário, valor total, EAN (via `.toggle` + `.toggable` no `#Prod`)
   - Total: "Valor Total da Nota Fiscal" (prioridade sobre "Valor total R$")
   - Pagamento: meio de pagamento ("Cartão de Crédito"), valor (via `#Formas de Pagamento`)

3. **NfceExtractorService** — tenta XML primeiro (RS), depois HTML resumida (fallback), depois HTML completa (SP via POST)
   - **Ordem real atual:** XML → `btnVisualizarAbas` (SP completa, valida `!empty($result['itens'])`) → `tabResult` (SP resumida)
   - Aceita `?NfceImportLogger $logger = null` opcional

4. **FetchNfceXmlJob** — para SP, usa o fluxo de 2 requisições + cria NfceImportLog

### Mudanças no banco / modelos

- **Compra**: `forma_pagamento` removida (migration 130003); `conta_id`, `chave_acesso_nfce`, `status`, `transacao_id` adicionados
- **CompraModel**: `produtos()` hasManyThrough via `itens()`

### Mudanças no Filament

- **CompraResource**: selects usam `->options(pluck())`; form ganhou `conta_id`, seção de itens; coluna `conta.nome`
- **NfceImportLogResource**: novo resource read-only de logs

### Testes

- SP HTML fixture atualizado para a página completa
- Testes do parser SP com EAN, fantasia, pagamento, total corrigido
- Teste SP captcha → fallback resumida (`FetchNfceXmlJobTest`)

---

## Nota: problema EAN no SP (estado atual)

A SEFAZ-SP retornou **captcha/página de erro** no POST do `btnVisualizarAbas` (testado com URL real em 29/07). O extrator detecta 0 itens no resultado do postback e cai no fallback resumida — importação funciona, mas **EAN fica null** para notas de SP. EAN funciona via XML para RS/outros estados.
