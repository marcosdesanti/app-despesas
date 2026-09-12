<?php

namespace App\Services\Nfce;

class NfceExtractorService
{
    public function __construct(
        private readonly NfceParserService $xmlParser,
        private readonly NfceHtmlParserService $htmlParser,
        private readonly NfceFetchService $fetchService,
    ) {}

    public function extract(string $url, ?NfceImportLogger $logger = null): array
    {
        $logger?->info('Fazendo requisição à SEFAZ...');
        $html = $this->fetchService->fetchUrl($url);
        $logger?->info('Página obtida: ' . number_format(strlen($html) / 1024, 1) . ' KB');

        $xml = $this->tryExtractXml($html);
        if ($xml !== null) {
            $logger?->info('XML embutido detectado, fazendo parsing...');
            return $this->xmlParser->parse($xml);
        }

        if (str_contains($html, 'btnVisualizarAbas')) {
            $logger?->info('Formato SP detectado, tentando POST para página completa...');
            $result = $this->htmlParser->parse($html);

            if (!empty($result['itens'])) {
                try {
                    $completaHtml = $this->fetchService->fetchCompletaSp($url);
                    $completa = $this->htmlParser->parse($completaHtml);
                    if (!empty($completa['itens'])) {
                        $result['itens'] = $this->mergeEan($result['itens'], $completa['itens']);
                        $logger?->info('EAN extraído via página completa para ' . count($completa['itens']) . ' itens');
                    } else {
                        $logger?->warning('POST retornou página sem itens (possível captcha), mantendo resumida...');
                    }
                } catch (\Throwable $e) {
                    $logger?->warning('POST para página completa falhou: ' . $e->getMessage() . ', mantendo resumida...');
                }
            }

            return $result;
        }

        if (str_contains($html, 'id="tabResult"')) {
            $logger?->info('Parseando página resumida (EAN não disponível)...');
            return $this->htmlParser->parse($html);
        }

        throw new \RuntimeException('Formato de NFC-e não reconhecido.');
    }

    private function mergeEan(array $resumidaItens, array $completaItens): array
    {
        $eanPorNome = [];
        foreach ($completaItens as $item) {
            $nome = $item['nome'] ?? '';
            if ($nome !== '' && !empty($item['ean']) && !isset($eanPorNome[$nome])) {
                $eanPorNome[$nome] = $item['ean'];
            }
        }

        foreach ($resumidaItens as $index => $item) {
            $resumidaItens[$index]['ean'] = $eanPorNome[$item['nome'] ?? ''] ?? ($completaItens[$index]['ean'] ?? null);
        }

        return $resumidaItens;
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
