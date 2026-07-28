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
            $fetchService = app(NfceFetchService::class);
            $html = $fetchService->fetchUrl($this->url);

            $dados = $extractor->extract($html);

            if (empty($dados['itens'])) {
                throw new \RuntimeException('Não foi possível extrair os itens da NFC-e. Verifique se a URL é válida.');
            }

            $preview->update([
                'estabelecimento_json' => $dados['estabelecimento'],
                'itens_json' => $dados['itens'],
                'valor_total' => $dados['valor_total'],
                'status' => 'ready',
            ]);
        } catch (\Throwable $e) {
            $preview->update([
                'status' => 'error',
                'error_message' => $e->getMessage(),
            ]);
        }
    }
}
