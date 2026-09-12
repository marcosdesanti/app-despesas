<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class NormalizarImagemProdutosParaUrlRelativa extends Migration
{
    public function up(): void
    {
        DB::table('produtos')
            ->whereNotNull('imagem')
            ->select(['id', 'imagem'])
            ->chunkById(200, function ($produtos): void {
                foreach ($produtos as $produto) {
                    $imagem = $produto->imagem;

                    if (! str_starts_with($imagem, 'http') || ! str_contains($imagem, '/storage/')) {
                        continue;
                    }

                    $caminho = parse_url($imagem, PHP_URL_PATH);

                    DB::table('produtos')
                        ->where('id', $produto->id)
                        ->update(['imagem' => $caminho]);
                }
            });
    }

    public function down(): void
    {
        // Irreversível: não há como reconstruir o host original das URLs.
    }
}