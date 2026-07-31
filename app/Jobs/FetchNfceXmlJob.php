<?php

namespace App\Jobs;

use App\Models\NfcePreview;
use App\Services\Nfce\NfceExtractorService;
use App\Services\Nfce\NfceImportLogger;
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

        $logger = NfceImportLogger::start($this->userId, $this->url, $this->token);
        $logger->info('Iniciando processamento da importação');

        $preview->update(['status' => 'processing']);

        try {
            $dados = $extractor->extract($this->url, $logger);

            if (empty($dados['itens'])) {
                throw new \RuntimeException('Não foi possível extrair os itens da NFC-e. Verifique se a URL é válida.');
            }

            $logger->info('Extraídos ' . count($dados['itens']) . ' itens, valor total R$ ' . number_format($dados['valor_total'], 2, ',', '.'));

            $updateData = [
                'estabelecimento_json' => $dados['estabelecimento'],
                'itens_json' => $dados['itens'],
                'valor_total' => $dados['valor_total'],
                'forma_pagamento' => $dados['forma_pagamento'] ?? null,
                'status' => 'completed',
            ];

            if (!empty($dados['telefone'])) {
                $updateData['estabelecimento_json'] = array_merge(
                    $dados['estabelecimento'],
                    ['telefone' => $dados['telefone']]
                );
            }

            $preview->update($updateData);

            $logger->setResponseData($dados);
            $logger->info('Preview salvo no banco com token: ' . $this->token);
            $logger->finished('completed');
        } catch (\Throwable $e) {
            $logger->error($e->getMessage());
            $logger->setResponseData(null);
            $logger->finished('error', $e->getMessage());

            $preview->update([
                'status' => 'error',
                'error_message' => $e->getMessage(),
            ]);
        }
    }
}
