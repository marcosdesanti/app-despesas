# Design: Imagem de produto (auto por EAN + manual no Filament)

**Data:** 2026-09-11
**Status:** Aprovado pelo usuário (brainstorming)

## Objetivo

Ao cadastrar um produto (via importação NFC-e e/ou cadastro manual no Filament), permitir que ele tenha uma imagem: obtida automaticamente da internet pelo código de barras (EAN) e/ou informada manualmente (URL ou upload de arquivo). A imagem passa a constar na listagem de produtos, no formulário e na resposta da API REST consumida pelo app Android.

## Decisões de produto (confirmadas no brainstorming)

- **Origem da imagem:** híbrida — automática pelo EAN (Open Food Facts) + manual (URL ou upload) no Filament.
- **Armazenamento:** híbrido — tenta baixar e salvar localmente; se falhar, guarda a URL externa; nada encontrado → `null`.
- **Onde aparece:** listagem/formulário do `ProdutoResource` (Filament) + resposta da API REST.
- **Disparo automático:** na criação do produto com EAN e no backfill de EAN, mais botão "Buscar imagem pelo EAN" no formulário.
- **Fonte automática:** Open Food Facts (`https://world.openfoodfacts.org/api/v2/product/{ean}.json`), campo `image_front_url`. Requer `User-Agent` no header. Cobertura de produtos BR é baixa — produtos sem registro ficam sem imagem e dependem do manual.

## Arquitetura

**Novo serviço — `ProdutoImagemService`** (`app/Services/Produto/ProdutoImagemService.php`)

Responsabilidade única: resolver a imagem de um `Produto` a partir de EAN/URL, persistindo na coluna `imagem`. Sempre usa `Http::fake()`-able (`Illuminate\Support\Facades\Http`), mesmo precedente de `NfceFetchService`.

- `buscarPeloEan(Produto $produto): void`
  - Se `$produto->ean` vazio → no-op.
  - Consulta OFF com timeout curto e `User-Agent` (`App-Despesas/0.1`).
  - Sem produto (`status: 0`) ou sem `image_front_url` → deixa `null` e loga (`Log::info`) — nunca lança exceção.
  - Com `image_front_url` → baixa a imagem, valida e salva em `storage/public/produtos/{ean}.{ext}`; grava URL local. Se o download falhar na validação → fallback: gravar a URL externa (se o conteúdo for válido) ou `null`.
- `definirPorUrl(Produto $produto, string $url): void` — valida a URL (HTTP 2xx, content-type `image/*`), grava a URL externa em `imagem`. Não baixa.
- `baixarParaLocal(string $url, string $nomeArquivo): ?string` — download (timeout 15s), valida scheme `http/https`, content-type `image/*`, tamanho ≤ 2 MB; deriva extensão do content-type; salva no disco `public` (`visibility => public`), diretório `produtos/`; retorna a URL local (`/storage/produtos/{nomeArquivo}`).

**Novo job — `BuscarImagemProdutoJob`** (`app/Jobs/BuscarImagemProdutoJob.php`)

- `__construct(public int $produtoId)`, `handle(ProdutoImagemService $service)`.
- Só processa se o produto tem EAN e `imagem` vazia (evita refazer).
- Disparado via **`dispatchAfterResponse()`** nos pontos de criação/backfill de EAN, para não travar a tela do wizard/API. Com `QUEUE_CONNECTION=sync` (atual), roda logo após a resposta; com um worker real, vira assíncrono sem mudança de código.

**Integrações**

1. `CompraService::buscarOuCriarProduto` (`app/Services/Compra/CompraService.php`) — ponto de entrada único da importação, com 2 caminhos:
   - `Produto::create(...)` com `ean` preenchido → após criar, `BuscarImagemProdutoJob::dispatchAfterResponse($produto->id)`.
   - Backfill de `ean` em produto existente onde a imagem ainda é `null` → dispara o mesmo job.
2. `ProdutoResource` (`app/Filament/Resources/ProdutoResource.php`)
   - **Form:** três mecanismos gravando na coluna `imagem`:
     - `FileUpload` (`disk public`, diretório `produtos/`, preview de imagem) — upload local.
     - `TextInput` "URL da imagem" — URL externa validada.
     - Botão `Action` "Buscar imagem pelo EAN" — chama `ProdutoImagemService::buscarPeloEan`, exibe `Notification` (sucesso/"imagem não encontrada para este EAN — use URL/upload"), completa o form. Desabilitado quando o produto não tem EAN.
   - **Reconciliação ao salvar:** arquivo local (FileUpload) tem prioridade; senão URL preenchida; senão preserva o valor existente.
   - **Tabela:** `ImageColumn` na coluna `imagem`.
3. **API REST (Android)** — sem mudança: `CompraResource`/`->toArray()` dos itens já serializa a coluna `imagem` de `produto` (`CompraController::index/show`).

## Persistência

- Migration `add_imagem_to_produtos_table`: `imagem` string **nullable**.
- `Produto::$fillable` += `'imagem'`. Sem cast.
- Arquivos em `storage/app/public/produtos/{ean}.{ext}` (fallback `{id}` para produto sem EAN no upload manual); servidos em `/storage/produtos/...`.
- **`php artisan storage:link` necessário** (symlink ainda não existe) — parte da implementação.

## Tratamento de erros

- Importação automática: falhas **silenciosas** (timeout, OFF sem produto, download recusado, content-type não-imagem, > 2 MB) — nunca quebram a compra. Loga apenas diagnóstico.
- Botão no Filament: falha vira `Notification`.
- URL manual inválida (HTTP ≥ 400): flag de validação no formulário.
- Download: só `http/https`; extensão derivada do content-type (nunca da URL); 2 MB máx; 15s timeout.

## Testes (PHPUnit)

- `ProdutoImagemServiceTest` (+ `Http::fake()`):
  1. OFF com `image_front_url` → baixa bytes falsos, valida, grava URL local `produtos/{ean}.jpg` e coluna `imagem`.
  2. OFF `status 0` (sem produto) → coluna `null`, sem exceção.
  3. Download devolvendo HTML/não-imagem → não grava `imagem`.
  4. `definirPorUrl` válida → grava; inválida (400) → não grava e indica erro.
- `BuscarImagemProdutoJobTest`: produto com EAN e sem imagem → após run, preenche; com imagem → não refaz.
- `CompraServiceTest` (ajustes): criação de produto com EAN e backfill de EAN disparam o job.
- `ProdutoResourceTest`: upload e URL reconciliam a coluna `imagem`; botão invoca o serviço.
- API/integration: `GET /compras/{compra}` retorna `itens[].produto.imagem`.

## Fora de escopo (YAGNI)

- Sem Spatie Media Library / Intervention (uma foto por produto; nenhum processamento).
- Sem backfill em massa de produtos existentes (base atual está sem produtos; o botão por produto cobre os casos futuros).
- Sem cache de busca OFF.