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
            try {
                $completaHtml = $this->fetchService->fetchCompletaSp($url);
                $result = $this->htmlParser->parse($completaHtml);
                if (!empty($result['itens'])) {
                    $logger?->info('Página completa obtida com sucesso via POST, EAN extraído');
                    return $result;
                }
                $logger?->warning('POST retornou página sem itens (possível captcha), tentando resumida...');
            } catch (\Throwable $e) {
                $logger?->warning('POST para página completa falhou: ' . $e->getMessage());
            }
        }

        if (str_contains($html, 'id="tabResult"')) {
            $logger?->info('Parseando página resumida (EAN não disponível)...');
            return $this->htmlParser->parse($html);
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
