<?php

namespace App\Services\Nfce;

class NfceExtractorService
{
    public function __construct(
        private readonly NfceParserService $xmlParser,
        private readonly NfceHtmlParserService $htmlParser,
    ) {}

    public function extract(string $html): array
    {
        $xml = $this->tryExtractXml($html);
        if ($xml !== null) {
            return $this->xmlParser->parse($xml);
        }

        return $this->htmlParser->parse($html);
    }

    private function tryExtractXml(string $html): ?string
    {
        preg_match('/var\s+xml\s*=\s*"([^"]+)"/', $html, $matches);

        if (empty($matches[1])) {
            return null;
        }

        $decoded = base64_decode($matches[1]);

        if ($decoded === false || $decoded === '') {
            return null;
        }

        return $decoded;
    }

    public function detectFormat(string $html): string
    {
        if ($this->tryExtractXml($html) !== null) {
            return 'xml';
        }

        if (str_contains($html, 'id="tabResult"') || str_contains($html, 'id="totalNota"')) {
            return 'html_resumida';
        }

        return 'unknown';
    }
}
