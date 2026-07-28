# Melhorias na Importação NFC-e — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans.

**Goal:** Fix 6 issues in NFC-e import: missing fantasy name, wrong transacao label, empty payment method, wrong total value, missing EAN, missing produtos relationship.

**Architecture:** SP NFC-e now uses a 2-request flow (GET → POST with viewstate) to obtain the complete tabbed HTML page. A unified HTML parser extracts all fields from labeled `<label>`/`<span>` pairs organized in `<fieldset>` sections.

**Tech Stack:** Laravel, Filament, DOMDocument, Guzzle HTTP (via Laravel Http facade)

**Files to modify:**
- `app/Services/Nfce/NfceFetchService.php` — add postback support
- `app/Services/Nfce/NfceHtmlParserService.php` — rewrite parser for completa page
- `app/Services/Nfce/NfceExtractorService.php` — use postback for SP
- `app/Jobs/FetchNfceXmlJob.php` — handle SP 2-request flow
- `app/Models/Compra.php` — add produtos() relationship
- `app/Filament/Resources/CompraResource.php` — fix transacao select
- `tests/Feature/Nfce/FetchNfceXmlJobTest.php` — update tests
- `tests/Fixtures/nfce-sp.html` — replace with full page fixture

---

### Task 1: Update NfceFetchService with postback support for SP

**Files:**
- Modify: `app/Services/Nfce/NfceFetchService.php`

- [ ] **Step 1: Add fetchCompletaSp method**

```php
public function fetchCompletaSp(string $url): string
{
    // Step 1: GET the initial QRCode page
    $response = Http::timeout(30)
        ->withUserAgent('Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36')
        ->withHeaders([
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Accept-Language' => 'pt-BR,pt;q=0.9',
        ])
        ->get($url);

    if ($response->failed()) {
        throw new \RuntimeException('Falha ao acessar NFC-e SP: HTTP ' . $response->status());
    }

    $html = $response->body();

    // Step 2: Extract viewstate
    $viewstate = $this->extractInputValue($html, '__VIEWSTATE');
    $eventValidation = $this->extractInputValue($html, '__EVENTVALIDATION');
    $viewStateGenerator = $this->extractInputValue($html, '__VIEWSTATEGENERATOR');

    // Step 3: Build action URL from form action
    $action = $this->extractFormAction($html);
    $postUrl = $action ?: $url;

    // Step 4: POST to trigger Visualizar em Abas
    $postResponse = Http::timeout(30)
        ->withUserAgent('Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36')
        ->withHeaders([
            'Content-Type' => 'application/x-www-form-urlencoded',
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Accept-Language' => 'pt-BR,pt;q=0.9',
        ])
        ->asForm()
        ->post($postUrl, [
            '__VIEWSTATE' => $viewstate,
            '__EVENTVALIDATION' => $eventValidation,
            '__VIEWSTATEGENERATOR' => $viewStateGenerator,
            '__EVENTTARGET' => 'btnVisualizarAbas',
            '__EVENTARGUMENT' => '',
        ]);

    if ($postResponse->failed()) {
        throw new \RuntimeException('Falha ao carregar visão completa NFC-e SP: HTTP ' . $postResponse->status());
    }

    return $postResponse->body();
}

private function extractInputValue(string $html, string $id): string
{
    preg_match('/id="' . preg_quote($id, '/') . '"\s+value="([^"]*)"/', $html, $m);
    return $m[1] ?? '';
}

private function extractFormAction(string $html): string
{
    preg_match('/<form[^>]*action="([^"]+)"/', $html, $m);
    if (empty($m[1])) return '';
    // Resolve relative URL
    $formAction = $m[1];
    if (str_starts_with($formAction, 'http')) return $formAction;
    // Assume absolute path relative to the SEFAZ base
    $parsed = parse_url($url);
    if (!empty($parsed['host'])) {
        return 'https://www.nfce.fazenda.sp.gov.br/NFCeConsultaPublica/Paginas/' . ltrim($formAction, '/');
    }
    return $formAction;
}
```

Wait, the `extractFormAction` needs the original URL. Let me adjust - pass the URL as parameter.

Actually, let me simplify - just resolve the action URL properly:

- [ ] **Step 2: Write the complete updated NfceFetchService**

```php
<?php

namespace App\Services\Nfce;

use Illuminate\Support\Facades\Http;

class NfceFetchService
{
    public function fetchUrl(string $url): string
    {
        $response = Http::timeout(30)
            ->withUserAgent('Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36')
            ->withHeaders([
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language' => 'pt-BR,pt;q=0.9',
            ])
            ->get($url);

        if ($response->failed()) {
            throw new \RuntimeException('Falha ao acessar NFC-e: HTTP ' . $response->status());
        }

        return $response->body();
    }

    public function fetchCompletaSp(string $url): string
    {
        $html = $this->fetchUrl($url);

        $viewstate = $this->extractInputValue($html, '__VIEWSTATE');
        $eventValidation = $this->extractInputValue($html, '__EVENTVALIDATION');
        $viewStateGenerator = $this->extractInputValue($html, '__VIEWSTATEGENERATOR');

        $action = $this->extractFormAction($html, $url);
        $postUrl = $action ?: $url;

        $postResponse = Http::timeout(30)
            ->withUserAgent('Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36')
            ->withHeaders([
                'Content-Type' => 'application/x-www-form-urlencoded',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language' => 'pt-BR,pt;q=0.9',
            ])
            ->asForm()
            ->post($postUrl, [
                '__VIEWSTATE' => $viewstate,
                '__EVENTVALIDATION' => $eventValidation,
                '__VIEWSTATEGENERATOR' => $viewStateGenerator,
                '__EVENTTARGET' => 'btnVisualizarAbas',
                '__EVENTARGUMENT' => '',
            ]);

        if ($postResponse->failed()) {
            throw new \RuntimeException('Falha ao carregar visão completa SP: HTTP ' . $postResponse->status());
        }

        return $postResponse->body();
    }

    public static function buildUrlFromChave(string $chaveAcesso): string
    {
        $uf = substr($chaveAcesso, 0, 2);
        return match ($uf) {
            '35' => sprintf(
                'https://www.nfce.fazenda.sp.gov.br/NFCeConsultaPublica/Paginas/ConsultaQRCode.aspx?p=%s|2|1|1|1',
                $chaveAcesso
            ),
            default => sprintf(
                'https://www.sefaz.rs.gov.br/NFCE/NFCE-COM.aspx?p=%s',
                $chaveAcesso
            ),
        };
    }

    private function extractInputValue(string $html, string $id): string
    {
        preg_match('/id="' . preg_quote($id, '/') . '"\s+value="([^"]*)"/', $html, $m);
        return $m[1] ?? '';
    }

    private function extractFormAction(string $html, string $currentUrl): string
    {
        preg_match('/<form[^>]*action="([^"]+)"/', $html, $m);
        if (empty($m[1])) return '';
        $action = $m[1];
        if (str_starts_with($action, 'http')) return $action;
        // Resolve relative URL against the directory of currentUrl
        $base = dirname($currentUrl);
        return $base . '/' . ltrim($action, '/');
    }
}
```

- [ ] **Step 3: Run tests to verify nothing broken**

```bash
php artisan test --env=testing
```
Expected: tests pass (existing ones still work)

- [ ] **Step 4: Commit**

```bash
git add app/Services/Nfce/NfceFetchService.php
git commit -m "feat: add SP postback support to fetch completa page"
```

---

### Task 2: Rewrite NfceHtmlParserService for the SP full page

**Files:**
- Modify: `app/Services/Nfce/NfceHtmlParserService.php`
- Modify: `tests/Feature/Nfce/FetchNfceXmlJobTest.php`

**Interfaces:**
- Consumes: full HTML from `NfceFetchService::fetchCompletaSp()`
- Produces: `['estabelecimento' => [...], 'itens' => [...], 'valor_total' => float, 'chave_acesso' => string, 'forma_pagamento' => string]`

- [ ] **Step 1: Rewrite the parser to handle both resumida and completa formats**

The parser needs to handle two HTML formats:
1. **Resumida** (fallback) — `#tabResult` with items in `<tr id="Item + N">`
2. **Completa** (preferred for SP) — sections in `<fieldset>` with `<label>`/`<span>` pairs

Write the new parser:

```php
<?php

namespace App\Services\Nfce;

use DOMDocument;
use DOMXPath;

class NfceHtmlParserService
{
    public function parse(string $html): array
    {
        $dom = new DOMDocument;
        @$dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
        $xpath = new DOMXPath($dom);

        // Detect format
        $isCompleta = $xpath->query("//div[@id='Emitente']")->length > 0;

        if ($isCompleta) {
            return $this->parseCompleta($xpath);
        }

        return $this->parseResumida($xpath);
    }

    private function parseCompleta(DOMXPath $xpath): array
    {
        $estabelecimento = $this->extrairEstabelecimentoCompleta($xpath);
        $itens = $this->extrairItensCompleta($xpath);
        $valorTotal = $this->extrairValorTotalCompleta($xpath);
        $chaveAcesso = $this->extrairChaveAcessoCompleta($xpath);
        $formaPagamento = $this->extrairFormaPagamento($xpath);

        return [
            'estabelecimento' => $estabelecimento,
            'itens' => $itens,
            'valor_total' => $valorTotal,
            'chave_acesso' => $chaveAcesso,
            'forma_pagamento' => $formaPagamento,
        ];
    }

    private function extrairEstabelecimentoCompleta(DOMXPath $xpath): array
    {
        $emitDiv = $xpath->query("//div[@id='Emitente']");
        if ($emitDiv->length === 0) {
            return ['cnpj' => '', 'nome' => '', 'nome_fiscal' => '', 'nome_fantasia' => '', 'endereco' => ''];
        }

        $ctx = $emitDiv->item(0);

        $cnpj = $this->extrairLabelSpan($xpath, $ctx, 'CNPJ');
        $nome = $this->extrairLabelSpan($xpath, $ctx, 'Nome / Razão Social');
        $fantasia = $this->extrairLabelSpan($xpath, $ctx, 'Nome Fantasia');
        $logradouro = $this->extrairLabelSpan($xpath, $ctx, 'Endereço');
        $bairro = $this->extrairLabelSpan($xpath, $ctx, 'Bairro / Distrito');
        $municipio = $this->extrairLabelSpan($xpath, $ctx, 'Município');
        $uf = $this->extrairLabelSpan($xpath, $ctx, 'UF');

        $endereco = trim($logradouro . ($bairro ? ', ' . $bairro : '') . ($municipio ? ', ' . $municipio : '') . ($uf ? ', ' . $uf : ''));

        return [
            'cnpj' => preg_replace('/\D/', '', $cnpj),
            'nome' => $nome,
            'nome_fiscal' => $nome,
            'nome_fantasia' => $fantasia,
            'endereco' => $endereco,
        ];
    }

    private function extrairItensCompleta(DOMXPath $xpath): array
    {
        $itens = [];
        // Each product has a .toggle (summary) row followed by .toggable (detail) row
        $toggleTables = $xpath->query("//div[@id='Prod']//table[contains(@class,'toggle')]");
        $toggableTables = $xpath->query("//div[@id='Prod']//table[contains(@class,'toggable')]");

        $count = min($toggleTables->length, $toggableTables->length);

        for ($i = 0; $i < $count; $i++) {
            $summary = $toggleTables->item($i);
            $detail = $toggableTables->item($i);

            // Extract from summary row
            $nome = '';
            $nomeNodes = $xpath->query(".//td[contains(@class,'fixo-prod-serv-descricao')]/span", $summary);
            if ($nomeNodes->length > 0) {
                $nome = trim($nomeNodes->item(0)->textContent);
            }

            $qtd = 1.0;
            $qtdNodes = $xpath->query(".//td[contains(@class,'fixo-prod-serv-qtd')]/span", $summary);
            if ($qtdNodes->length > 0) {
                $qtd = (float) str_replace(',', '.', str_replace('.', '', trim($qtdNodes->item(0)->textContent)));
            }

            $vlUnit = 0;
            $vlUnitNodes = $xpath->query(".//td[contains(@class,'fixo-prod-serv-vb')]/span", $summary);
            if ($vlUnitNodes->length > 0) {
                $vl = trim($vlUnitNodes->item(0)->textContent);
                $vlUnit = (float) str_replace(['.', ','], ['', '.'], str_replace('.', '', $vl));
            }

            // Extract EAN from detail
            $ean = null;
            $eanLabel = $this->findLabelNode($xpath, $detail, 'Código EAN Comercial');
            if ($eanLabel) {
                $eanSpan = $xpath->query("following-sibling::span[1]", $eanLabel);
                if ($eanSpan->length > 0) {
                    $eanValue = trim($eanSpan->item(0)->textContent);
                    if ($eanValue !== '' && strtoupper($eanValue) !== 'SEM GTIN') {
                        $ean = $eanValue;
                    }
                }
            }

            // Extract quantity from detail if needed
            $qtdDetail = $qtd;
            $qtdLabel = $this->findLabelNode($xpath, $detail, 'Quantidade Comercial');
            if ($qtdLabel) {
                $qtdSpan = $xpath->query("following-sibling::span[1]", $qtdLabel);
                if ($qtdSpan->length > 0) {
                    $qtdDetail = (float) str_replace(',', '.', str_replace('.', '', trim($qtdSpan->item(0)->textContent)));
                }
            }

            // Extract total from detail
            $totalLabel = $this->findLabelNode($xpath, $detail, 'Valor Total Bruto');
            $vlTotal = $vlUnit * $qtdDetail;
            if ($totalLabel) {
                $totalSpan = $xpath->query("following-sibling::span[1]", $totalLabel);
                if ($totalSpan->length > 0) {
                    $vlTotal = (float) str_replace(['.', ','], ['', '.'], trim($totalSpan->item(0)->textContent));
                }
            }

            $itens[] = [
                'ean' => $ean,
                'nome' => $nome,
                'quantidade' => $qtdDetail,
                'valor_unitario' => $vlUnit,
                'valor_total' => $vlTotal,
            ];
        }

        return $itens;
    }

    private function extrairValorTotalCompleta(DOMXPath $xpath): float
    {
        // Look for "Valor Total da Nota Fiscal" in the header section
        $totalNodes = $xpath->query("//label[contains(text(),'Valor Total da Nota Fiscal')]/following-sibling::span[1]");
        if ($totalNodes->length > 0) {
            $v = trim($totalNodes->item(0)->textContent);
            return (float) str_replace(['.', ','], ['', '.'], $v);
        }
        return 0;
    }

    private function extrairChaveAcessoCompleta(DOMXPath $xpath): string
    {
        // Look for the chave in the Dados da NF-e section
        $chaveNodes = $xpath->query("//span[contains(@class,'chave')]");
        if ($chaveNodes->length > 0) {
            return preg_replace('/\D/', '', $chaveNodes->item(0)->textContent);
        }
        // Try in the header
        $headerNodes = $xpath->query("//label[contains(text(),'Chave de acesso')]/following-sibling::span[1]");
        if ($headerNodes->length > 0) {
            return preg_replace('/\D/', '', $headerNodes->item(0)->textContent);
        }
        return '';
    }

    private function extrairFormaPagamento(DOMXPath $xpath): string
    {
        // Look in the "Formas de Pagamento" section for "Meio de Pagamento" value
        $pagNodes = $xpath->query("//legend[contains(text(),'Formas de Pagamento')]/ancestor::fieldset//label[contains(text(),'Meio de Pagamento')]/ancestor::tr/following-sibling::tr[1]//span");
        if ($pagNodes->length > 0) {
            $texto = trim($pagNodes->item(0)->textContent);
            // "3 - Cartão de Crédito" → "Cartão de Crédito"
            if (preg_match('/\d+\s*-\s*(.+)/', $texto, $m)) {
                return trim($m[1]);
            }
            return $texto;
        }
        return '';
    }

    private function extrairLabelSpan(DOMXPath $xpath, \DOMNode $ctx, string $labelText): string
    {
        $nodes = $xpath->query(".//label[contains(text(),'" . str_replace("'", "\\'", $labelText) . "')]/following-sibling::span[1]", $ctx);
        if ($nodes->length > 0) {
            return trim($nodes->item(0)->textContent);
        }
        return '';
    }

    private function findLabelNode(DOMXPath $xpath, \DOMNode $ctx, string $labelText): ?\DOMNode
    {
        $nodes = $xpath->query(".//label[contains(text(),'" . str_replace("'", "\\'", $labelText) . "')]", $ctx);
        if ($nodes->length > 0) {
            return $nodes->item(0);
        }
        return null;
    }

    // --- Resumida parser (existing, kept for RS fallback) ---

    private function parseResumida(DOMXPath $xpath): array
    {
        $estabelecimento = $this->extrairEstabelecimentoResumida($xpath);
        $itens = $this->extrairItensResumida($xpath);
        $valorTotal = $this->extrairValorTotalResumida($xpath);
        $chaveAcesso = $this->extrairChaveAcessoResumida($xpath);

        return [
            'estabelecimento' => $estabelecimento,
            'itens' => $itens,
            'valor_total' => $valorTotal,
            'chave_acesso' => $chaveAcesso,
        ];
    }

    private function extrairEstabelecimentoResumida(DOMXPath $xpath): array
    {
        $nome = '';
        $nodes = $xpath->query("//*[@id='u20']");
        if ($nodes->length > 0) {
            $nome = trim($nodes->item(0)->textContent);
        }

        $cnpj = '';
        $textNodes = $xpath->query("//div[@class='text'][contains(text(),'CNPJ:')]");
        if ($textNodes->length > 0) {
            $texto = $textNodes->item(0)->textContent;
            if (preg_match('/CNPJ:\s*([\d\.\/\-]+)/', $texto, $m)) {
                $cnpj = preg_replace('/\D/', '', $m[1]);
            }
        }

        $endereco = '';
        $addrNodes = $xpath->query("//div[@class='txtCenter']/div[@class='text'][not(contains(text(),'CNPJ'))]");
        if ($addrNodes->length > 0) {
            $endereco = trim(preg_replace('/\s+/', ' ', $addrNodes->item(0)->textContent));
        }

        return [
            'cnpj' => $cnpj,
            'nome' => $nome,
            'nome_fiscal' => $nome,
            'nome_fantasia' => '',
            'endereco' => $endereco,
        ];
    }

    private function extrairItensResumida(DOMXPath $xpath): array
    {
        $itens = [];
        $rows = $xpath->query("//table[@id='tabResult']/tr");

        foreach ($rows as $row) {
            $nome = '';
            $nomeNodes = $xpath->query(".//span[@class='txtTit']", $row);
            if ($nomeNodes->length > 0) {
                $nome = trim($nomeNodes->item(0)->textContent);
            }

            $qtd = 1;
            $qtdNodes = $xpath->query(".//span[@class='Rqtd']", $row);
            if ($qtdNodes->length > 0) {
                $texto = $qtdNodes->item(0)->textContent;
                if (preg_match('/Qtde\.:\s*([\d,]+)/', $texto, $m)) {
                    $qtd = (float) str_replace(',', '.', $m[1]);
                }
            }

            $vlUnit = 0;
            $vlUnitNodes = $xpath->query(".//span[@class='RvlUnit']", $row);
            if ($vlUnitNodes->length > 0) {
                $texto = $vlUnitNodes->item(0)->textContent;
                if (preg_match('/([\d\.]+,\d{2})/', $texto, $m)) {
                    $vlUnit = (float) str_replace(['.', ','], ['', '.'], $m[1]);
                }
            }

            $vlTotal = 0;
            $vlTotalNodes = $xpath->query(".//span[@class='valor']", $row);
            if ($vlTotalNodes->length > 0) {
                $vl = trim($vlTotalNodes->item(0)->textContent);
                $vlTotal = (float) str_replace(['.', ','], ['', '.'], $vl);
            }

            if ($nome !== '') {
                $itens[] = [
                    'ean' => null,
                    'nome' => $nome,
                    'quantidade' => $qtd,
                    'valor_unitario' => $vlUnit,
                    'valor_total' => $vlTotal,
                ];
            }
        }

        return $itens;
    }

    private function extrairValorTotalResumida(DOMXPath $xpath): float
    {
        // Look for "Valor a pagar R$:" first (net total with discounts)
        $totalDivs = $xpath->query("//div[@id='totalNota']");
        if ($totalDivs->length > 0) {
            $linhas = $xpath->query(".//div[@id='linhaTotal']", $totalDivs->item(0));
            foreach ($linhas as $linha) {
                $texto = trim($linha->textContent);
                if (preg_match('/Valor a pagar.*?([\d\.]+,\d{2})/', $texto, $m)) {
                    return (float) str_replace(['.', ','], ['', '.'], $m[1]);
                }
            }
            // Fallback to "Valor total"
            foreach ($linhas as $linha) {
                $texto = trim($linha->textContent);
                if (preg_match('/Valor total.*?([\d\.]+,\d{2})/', $texto, $m)) {
                    return (float) str_replace(['.', ','], ['', '.'], $m[1]);
                }
            }
        }

        return 0;
    }

    private function extrairChaveAcessoResumida(DOMXPath $xpath): string
    {
        $chaveNodes = $xpath->query("//span[@class='chave']");
        if ($chaveNodes->length > 0) {
            return preg_replace('/\D/', '', $chaveNodes->item(0)->textContent);
        }
        return '';
    }
}
```

- [ ] **Step 2: Run tests**

```bash
php artisan test --env=testing
```
Expected: pass

- [ ] **Step 3: Commit**

```bash
git add app/Services/Nfce/NfceHtmlParserService.php
git commit -m "feat: rewrite HTML parser to support full page format with EAN, fantasia, pagamento"
```

---

### Task 3: Update NfceExtractorService to use SP postback

**Files:**
- Modify: `app/Services/Nfce/NfceExtractorService.php`

- [ ] **Step 1: Inject NfceFetchService and auto-detect SP need**

```php
<?php

namespace App\Services\Nfce;

class NfceExtractorService
{
    public function __construct(
        private readonly NfceParserService $xmlParser,
        private readonly NfceHtmlParserService $htmlParser,
        private readonly NfceFetchService $fetchService,
    ) {}

    public function extract(string $url): array
    {
        $html = $this->fetchService->fetchUrl($url);

        // First try XML extraction (RS approach)
        $xml = $this->tryExtractXml($html);
        if ($xml !== null) {
            return $this->xmlParser->parse($xml);
        }

        // Check if it's an SP page (resumida view)
        if (str_contains($html, 'id="tabResult"')) {
            return $this->htmlParser->parse($html);
        }

        // For SP, try to get the completa page via postback
        if (str_contains($html, 'btnVisualizarAbas')) {
            $completaHtml = $this->fetchService->fetchCompletaSp($url);
            return $this->htmlParser->parse($completaHtml);
        }

        throw new \RuntimeException('Formato de NFC-e não reconhecido.');
    }

    private function tryExtractXml(string $html): ?string
    {
        preg_match('/var\s+xml\s*=\s*"([^"]+)"/', $html, $matches);
        if (empty($matches[1])) return null;
        $decoded = base64_decode($matches[1]);
        if ($decoded === false || $decoded === '') return null;
        return $decoded;
    }
}
```

- [ ] **Step 2: Run tests**

```bash
php artisan test --env=testing
```

- [ ] **Step 3: Commit**

```bash
git add app/Services/Nfce/NfceExtractorService.php
git commit -m "feat: auto-detect SP and use postback to get completa page"
```

---

### Task 4: Update FetchNfceXmlJob

**Files:**
- Modify: `app/Jobs/FetchNfceXmlJob.php`

- [ ] **Step 1: Update handle to pass URL to extractor**

The job already handles this correctly (passes URL, not chave). But the `forma_pagamento` is not being saved to preview. Let me add it.

```php
<?php

namespace App\Jobs;

use App\Models\NfcePreview;
use App\Services\Nfce\NfceExtractorService;
use App\Services\Nfce\NfceFetchService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class FetchNfceXmlJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 60;

    public function __construct(
        public int $userId,
        public string $url,
        public string $token,
    ) {}

    public function handle(NfceExtractorService $extractor): void
    {
        $preview = NfcePreview::where('token', $this->token)->first();

        if (!$preview) {
            return;
        }

        try {
            $dados = $extractor->extract($this->url);

            if (empty($dados['itens'])) {
                throw new \RuntimeException('Não foi possível extrair os itens da NFC-e. Verifique se a URL é válida.');
            }

            $updateData = [
                'estabelecimento_json' => $dados['estabelecimento'],
                'itens_json' => $dados['itens'],
                'valor_total' => $dados['valor_total'],
                'status' => 'ready',
            ];

            if (isset($dados['forma_pagamento'])) {
                $updateData['forma_pagamento'] = $dados['forma_pagamento'];
            }

            $preview->update($updateData);
        } catch (\Throwable $e) {
            $preview->update([
                'status' => 'error',
                'error_message' => $e->getMessage(),
            ]);
        }
    }
}
```

- [ ] **Step 2: Add `forma_pagamento` to NfcePreview model $fillable**

```php
// In app/Models/NfcePreview.php
protected $fillable = [
    'user_id', 'token', 'estabelecimento_json', 'itens_json',
    'chave_acesso', 'valor_total', 'data_expiracao', 'status', 'error_message',
    'forma_pagamento',
];
```

- [ ] **Step 3: Add `forma_pagamento` to nfce_previews migration (new migration)**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nfce_previews', function (Blueprint $table) {
            $table->string('forma_pagamento', 100)->nullable()->after('valor_total');
        });
    }

    public function down(): void
    {
        Schema::table('nfce_previews', function (Blueprint $table) {
            $table->dropColumn('forma_pagamento');
        });
    }
};
```

- [ ] **Step 4: Update ConfirmarCompraService to pass forma_pagamento to Compra**

```php
// In ConfirmarCompraService::confirmar()
$compra = Compra::create([
    'user_id' => $user->id,
    'estabelecimento_id' => $estabelecimento->id,
    'transacao_id' => null,
    'data_compra' => now(),
    'valor_total' => $preview->valor_total,
    'desconto' => 0,
    'forma_pagamento' => $preview->forma_pagamento,
    'chave_acesso_nfce' => $preview->chave_acesso,
]);
```

- [ ] **Step 5: Run migrations and tests**

```bash
php artisan migrate --env=testing && php artisan test --env=testing
```

- [ ] **Step 6: Commit**

```bash
git add -A
git commit -m "feat: save forma_pagamento from NFC-e to preview and compra"
```

---

### Task 5: Fix CompraResource transacao select and add desconto field

**Files:**
- Modify: `app/Filament/Resources/CompraResource.php`

- [ ] **Step 1: Change transacao_id relationship from 'id' to 'descricao'**

```php
Forms\Components\Select::make('transacao_id')
    ->relationship('transacao', 'descricao')
    ->nullable()
    ->searchable(),
```

Also add `nome_fantasia` to estabelecimento form and tabela.

- [ ] **Step 2: Commit**

```bash
git add app/Filament/Resources/CompraResource.php
git commit -m "fix: show transacao descricao instead of id in select"
```

---

### Task 6: Add produtos() relationship to Compra model

**Files:**
- Modify: `app/Models/Compra.php`

- [ ] **Step 1: Add hasManyThrough relationship**

```php
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

// In Compra class:
public function produtos(): HasManyThrough
{
    return $this->hasManyThrough(
        Produto::class,
        CompraItem::class,
        'compra_id',
        'id',
        'id',
        'produto_id'
    );
}
```

- [ ] **Step 2: Commit**

```bash
git add app/Models/Compra.php
git commit -m "feat: add produtos() hasManyThrough to Compra"
```

---

### Task 7: Update fixture and tests

**Files:**
- Modify: `tests/Fixtures/nfce-sp.html` — replace with full page fixture (430KB)
- Modify: `tests/Feature/Nfce/FetchNfceXmlJobTest.php` — update SP test

- [ ] **Step 1: Save the full SP page as fixture**

```bash
cp /tmp/nfce-sp-post.html tests/Fixtures/nfce-sp.html
```

- [ ] **Step 2: Update the SP test to check for new fields**

```php
public function test_job_parse_sp_html_atualiza_preview_ready(): void
{
    $user = User::factory()->create();
    $url = 'https://www.nfce.fazenda.sp.gov.br/NFCeConsultaPublica/Paginas/ConsultaQRCode.aspx?p=35260768232065000600653050000333571000654310|2|1|1|3c6b2d479cd758e2c43a3ebd7729416b293f5060';
    $token = (string) Str::uuid();

    NfcePreview::factory()->create([
        'user_id' => $user->id,
        'token' => $token,
        'status' => 'pending',
    ]);

    $spHtml = file_get_contents(base_path('tests/Fixtures/nfce-sp.html'));
    if ($spHtml === false) {
        $this->markTestSkipped('Fixture nfce-sp.html not found');
    }

    Http::fake([
        $url => Http::response($spHtml, 200),
    ]);

    $job = new FetchNfceXmlJob($user->id, $url, $token);
    $job->handle(app(NfceExtractorService::class));

    $preview = NfcePreview::where('token', $token)->first();

    $this->assertNotNull($preview);
    $this->assertEquals('ready', $preview->status);
    $this->assertEquals('68232065000600', $preview->estabelecimento_json['cnpj']);
    $this->assertStringContainsString('Passa', $preview->estabelecimento_json['nome']);
    $this->assertArrayHasKey('nome_fantasia', $preview->estabelecimento_json);
    $this->assertCount(27, $preview->itens_json);
    // Check first item has EAN
    $this->assertArrayHasKey('ean', $preview->itens_json[0]);
    // Check total is the correct one (273.48, not 274.55)
    $this->assertEquals(273.48, (float) $preview->valor_total);
    // Check forma_pagamento
    $this->assertEquals('Cartão de Crédito', $preview->forma_pagamento);
}
```

- [ ] **Step 3: Run tests**

```bash
php artisan test --env=testing
```

- [ ] **Step 4: Commit**

```bash
git add tests/
git commit -m "test: update SP fixture and test for new fields"
```

---

### Task 8: Production migration

- [ ] **Step 1: Run migration for production database**

```bash
php artisan migrate
```

- [ ] **Step 2: Push**

```bash
git push
```
