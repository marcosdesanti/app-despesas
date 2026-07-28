<?php

namespace App\Services\Nfce;

use Illuminate\Support\Facades\Http;

class NfceFetchService
{
    public function fetch(string $chaveAcesso): string
    {
        $url = sprintf(
            'https://www.sefaz.rs.gov.br/NFCE/NFCE-COM.aspx?p=%s',
            $chaveAcesso
        );

        $response = Http::timeout(30)->get($url);

        if ($response->failed()) {
            throw new \RuntimeException(
                'Falha ao baixar NFC-e: HTTP ' . $response->status()
            );
        }

        $html = $response->body();

        preg_match('/var\s+xml\s*=\s*"([^"]+)"/', $html, $matches);

        if (empty($matches[1])) {
            throw new \RuntimeException('XML não encontrado na página da NFC-e');
        }

        $decoded = base64_decode($matches[1]);

        if ($decoded === false) {
            throw new \RuntimeException('Falha ao decodificar XML base64');
        }

        return $decoded;
    }

    public function buildUrl(string $chaveAcesso): string
    {
        return sprintf(
            'https://www.sefaz.rs.gov.br/NFCE/NFCE-COM.aspx?p=%s',
            $chaveAcesso
        );
    }
}
