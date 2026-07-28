<?php

namespace App\Services\Nfce;

use Illuminate\Support\Facades\Http;

class NfceFetchService
{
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
            throw new \RuntimeException(
                'Falha ao acessar NFC-e: HTTP ' . $response->status()
            );
        }

        return $response->body();
    }
}
