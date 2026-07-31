# Logs de Importação NFC-e

**Data:** 29/07/2026
**Status:** Aprovado

Baseado no spec: `2026-07-28-importacao-nfce-design.md`

---

## 1. Objetivo

Registrar todas as importações de NFC-e para auditoria e diagnóstico: o que foi solicitado (URL), o que foi respondido (dados extraídos), e o JSON gerado — com uma linha de log para cada operação realizada.

---

## 2. Arquitetura

```
FetchNfceXmlJob
  → NfceImportLogger::start(userId, url, token)
      → cria NfceImportLog (status: processing)
  → NfceExtractorService.extract(url, $logger)
      → logger->info()/warning()/error() em cada etapa
  → logger->setResponseData($dados)   # JSON completo extraído
  → logger->finished('completed')     # status + duration_ms
```

O logger é **opcional** (`?NfceImportLogger $logger = null`) — código existente que chama `extract($url)` continua funcionando sem log.

---

## 3. Tabela `nfce_import_logs`

Migration `2026_07_29_181121_create_nfce_import_logs_table`:

```php
Schema::create('nfce_import_logs', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->uuid('token')->nullable()->unique();
    $table->string('url');
    $table->string('status')->default('processing'); // processing | completed | error
    $table->longText('response_data')->nullable();   // JSON extraído (array cast)
    $table->text('error_message')->nullable();
    $table->json('log_lines')->nullable();           // [{level, message, context, created_at}]
    $table->integer('duration_ms')->nullable();
    $table->timestamps();
});
```

- `token` identifica o NfcePreview correlacionado (não é FK — pode ser null em casos de erro antes do preview)
- `response_data` guarda o JSON completo retornado pelo extractor
- `log_lines` é array de linhas: `{level, message, context[], created_at}`

---

## 4. NfceImportLogger (Service)

`app/Services/Nfce/NfceImportLogger.php`

```php
NfceImportLogger::start(int $userId, string $url, string $token): self
  → firstOrCreate por token (reuso em caso de re-processamento)

$logger->info(string $message, array $context = [])    // linha info
$logger->warning(string $message, array $context = []) // linha warning
$logger->error(string $message, array $context = [])   // linha error
$logger->addLine(string $level, string $message, array $context = [])
$logger->setResponseData(?array $data)                  // salva response_data
$logger->finished(string $status = 'completed', ?string $errorMessage = null)
  → status + duration_ms (microtime desde start)
$logger->getLogId(): int
```

- Cada `addLine` persiste imediatamente (`log_lines` recarregado + save) para não perder linhas se o job morrer
- `finished()` define `status` e `duration_ms`; `errorMessage` preenche `error_message`

---

## 5. Linhas registradas pelo fluxo

Exemplo real de importação SP (7 linhas):

```
1  info   Iniciando processamento da importação
2  info   Fazendo requisição à SEFAZ...
3  info   Página obtida: 27.3 KB
4  info   Formato SP detectado, tentando POST para página completa...
5  warning POST retornou página sem itens (possível captcha), tentando resumida...
6  info   Parseando página resumida (EAN não disponível)...
7  info   Extraídos 27 itens, valor total R$ 273,48
```

No sucesso, ainda: `Preview salvo no banco com token: {token}` + `setResponseData($dados)` + `finished('completed')`.
No erro: `error($e->getMessage())` + `setResponseData(null)` + `finished('error', $msg)`.

---

## 6. Filament Resource

`app/Filament/Resources/NfceImportLogResource.php` — menu **Compras > Logs de Importação** (navigationSort 6).

- **Read-only** — `canCreate()` retorna false; sem actions de editar/excluir
- **Pages:** `index` (ListNfceImportLogs), `view` (ViewNfceImportLog)

### 6.1 Lista

| Coluna | Notas |
|---|---|
| Data | `created_at` date('d/m/Y H:i'), sortable |
| URL | `limit(60)`, searchable, copyable |
| Status | badge (completed=success, error=danger, processing=warning) |
| Duração | `duration_ms` formatado em segundos |
| Erro | `error_message` (visível se presente) |

Filtros: `status` (SelectFilter processing/completed/error).
Default sort: `created_at desc`.

### 6.2 View

- **Requisição:** URL + data
- **Processamento:** status, duração, erro (se houver)
- **Linhas do Log:** `View::make('filament.resources.nfce-import-log-lines')` — lista numerada com ícone por nível (info/warning/error), timestamp e contexto em JSON
- **JSON Retornado:** `response_data` em `Textarea` com `JSON_PRETTY_PRINT` (via `formatStateUsing`), visível apenas se houver dados

---

## 7. Modelo

`app/Models/NfceImportLog` — `$guarded = []`, casts: `response_data` => array, `log_lines` => array, `duration_ms` => integer. Relação `user()` (BelongsTo).

Factory `database/factories/NfceImportLogFactory.php` — estados: `processing()`, `errored()`.

---

## 8. Testes

`tests/Unit/NfceImportLoggerTest.php` (8 testes):
- start cria log com status processing e URL/token corretos
- info/warning/error adicionam linhas com level correto
- setResponseData salva JSON
- finished atualiza status e duration_ms
- start com token existente reusa log (firstOrCreate)
- múltiplas linhas ficam em ordem

---

## 9. Integração

- `FetchNfceXmlJob::handle()` — cria logger, passa ao extractor, registra sucesso/erro
- `NfceExtractorService::extract($url, ?NfceImportLogger $logger = null)` — linhas por etapa (req, tamanho, formato detectado, postback, fallback, parsing)
- Os pontos de entrada (API `previewNfce` e página `ImportarNfce`) NÃO criam log diretamente — o job cuida de tudo, garantindo o token do preview
