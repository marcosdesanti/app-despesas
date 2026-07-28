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
        $base = dirname($currentUrl);
        return $base . '/' . ltrim($action, '/');
    }
}
