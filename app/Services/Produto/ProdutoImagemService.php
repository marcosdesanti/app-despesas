<?php

namespace App\Services\Produto;

use App\Models\Produto;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProdutoImagemService
{
    private const USER_AGENT = 'App-Despesas/0.1 (projeto pessoal; +https://localhost)';
    private const TIMEOUT_BUSCA = 10;
    private const TIMEOUT_DOWNLOAD = 15;
    private const MAX_TAMANHO_BYTES = 2097152;
    private const DIRETORIO = 'produtos';

    public function resolverImagemPeloEan(string $ean): ?string
    {
        $ean = trim($ean);
        if ($ean === '') {
            return null;
        }

        $imagemExterna = $this->buscarImagemNoOpenFoodFacts($ean);
        if ($imagemExterna === null) {
            return null;
        }

        $local = $this->baixarParaLocal($imagemExterna, $ean);
        if ($local !== null) {
            return $local;
        }

        return $this->urlExternaValida($imagemExterna) ? $imagemExterna : null;
    }

    public function buscarPeloEan(Produto $produto): void
    {
        if (blank($produto->ean) || filled($produto->imagem)) {
            return;
        }

        $imagem = $this->resolverImagemPeloEan((string) $produto->ean);

        if ($imagem === null) {
            Log::info('Imagem nao encontrada para produto.', [
                'produto_id' => $produto->id,
                'ean' => $produto->ean,
            ]);

            return;
        }

        $produto->update(['imagem' => $imagem]);
    }

    public function definirPorUrl(Produto $produto, string $url): bool
    {
        if (! $this->urlExternaValida($url)) {
            return false;
        }

        $produto->update(['imagem' => $url]);

        return true;
    }

    private function buscarImagemNoOpenFoodFacts(string $ean): ?string
    {
        try {
            $response = Http::timeout(self::TIMEOUT_BUSCA)
                ->withHeaders([
                    'User-Agent' => self::USER_AGENT,
                    'Accept' => 'application/json',
                ])
                ->get('https://world.openfoodfacts.org/api/v2/product/' . rawurlencode($ean) . '.json');
        } catch (\Throwable) {
            return null;
        }

        if ($response->failed()) {
            return null;
        }

        $dados = $response->json();
        if (($dados['status'] ?? 0) !== 1) {
            return null;
        }

        $imagem = $dados['product']['image_front_url'] ?? null;

        return is_string($imagem) && $imagem !== '' ? $imagem : null;
    }

    private function baixarParaLocal(string $url, string $identificador): ?string
    {
        if (! $this->schemeValido($url)) {
            return null;
        }

        try {
            $response = Http::timeout(self::TIMEOUT_DOWNLOAD)
                ->withHeaders(['User-Agent' => self::USER_AGENT])
                ->get($url);
        } catch (\Throwable) {
            return null;
        }

        if ($response->failed()) {
            return null;
        }

        $extensao = $this->extensaoPorContentType($response->header('Content-Type'));
        if ($extensao === null) {
            return null;
        }

        $conteudo = $response->body();
        if ($conteudo === '' || strlen($conteudo) > self::MAX_TAMANHO_BYTES) {
            return null;
        }

        $caminho = self::DIRETORIO . '/' . $this->nomeArquivo($identificador) . '.' . $extensao;
        Storage::disk('public')->put($caminho, $conteudo);

        return Storage::disk('public')->url($caminho);
    }

    private function urlExternaValida(string $url): bool
    {
        if (! $this->schemeValido($url)) {
            return false;
        }

        try {
            $response = Http::timeout(self::TIMEOUT_DOWNLOAD)
                ->withHeaders(['User-Agent' => self::USER_AGENT])
                ->get($url);
        } catch (\Throwable) {
            return false;
        }

        return $response->successful()
            && $this->extensaoPorContentType($response->header('Content-Type')) !== null;
    }

    private function schemeValido(string $url): bool
    {
        return in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true);
    }

    private function extensaoPorContentType(?string $contentType): ?string
    {
        $contentType = strtolower(trim((string) $contentType));

        return match (true) {
            str_starts_with($contentType, 'image/jpeg') => 'jpg',
            str_starts_with($contentType, 'image/png') => 'png',
            str_starts_with($contentType, 'image/webp') => 'webp',
            str_starts_with($contentType, 'image/gif') => 'gif',
            default => null,
        };
    }

    private function nomeArquivo(string $identificador): string
    {
        $limpo = preg_replace('/[^A-Za-z0-9_-]/', '', $identificador);

        return $limpo !== null && $limpo !== '' ? $limpo : (string) Str::uuid();
    }

    public static function urlImagemParaArmazenar(?string $valor): ?string
    {
        if (blank($valor)) {
            return null;
        }

        if (str_starts_with($valor, 'http') && str_contains($valor, '/storage/')) {
            $caminho = parse_url($valor, PHP_URL_PATH);

            if (is_string($caminho)) {
                return $caminho;
            }
        }

        return $valor;
    }

    public static function urlParaExibicao(?string $valor): ?string
    {
        if (blank($valor)) {
            return null;
        }

        if (str_starts_with($valor, 'http')) {
            return $valor;
        }

        if (str_starts_with($valor, '/')) {
            return url($valor);
        }

        return url('storage/'.$valor);
    }

    public static function reconciliarImagem(array $data, ?Produto $record = null): array
    {
        $arquivo = $data['imagem_arquivo'] ?? null;
        $url = $data['imagem_url'] ?? null;

        if (filled($arquivo)) {
            $data['imagem'] = Storage::disk('public')->url((string) $arquivo);
        } elseif (filled($url)) {
            $data['imagem'] = (string) self::urlImagemParaArmazenar((string) $url);
        } elseif ($record !== null) {
            $data['imagem'] = $record->imagem;
        } else {
            $data['imagem'] = null;
        }

        unset($data['imagem_arquivo'], $data['imagem_url']);

        return $data;
    }
}