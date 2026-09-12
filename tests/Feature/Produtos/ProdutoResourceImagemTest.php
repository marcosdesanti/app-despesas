<?php

namespace Tests\Feature\Produtos;

use App\Filament\Resources\ProdutoResource\Pages\CreateProduto;
use App\Models\Produto;
use App\Models\User;
use App\Services\Produto\ProdutoImagemService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProdutoResourceImagemTest extends TestCase
{
    use RefreshDatabase;

    public function test_arquivo_tem_prioridade_sobre_url(): void
    {
        Storage::fake('public');

        $data = ProdutoImagemService::reconciliarImagem([
            'nome' => 'PAO FRANCES KG',
            'imagem_arquivo' => 'produtos/foto-gerada.jpg',
            'imagem_url' => 'https://x.invalido/a.jpg',
        ]);

        $this->assertSame('/storage/produtos/foto-gerada.jpg', $data['imagem']);
        $this->assertArrayNotHasKey('imagem_arquivo', $data);
        $this->assertArrayNotHasKey('imagem_url', $data);
    }

    public function test_url_e_usada_quando_sem_arquivo(): void
    {
        Storage::fake('public');

        $data = ProdutoImagemService::reconciliarImagem([
            'nome' => 'PAO FRANCES KG',
            'imagem_arquivo' => null,
            'imagem_url' => 'https://x.invalido/foto.jpg',
        ]);

        $this->assertSame('https://x.invalido/foto.jpg', $data['imagem']);
    }

    public function test_preserva_imagem_existente_na_edicao(): void
    {
        Storage::fake('public');

        $produto = Produto::factory()->create(['imagem' => '/storage/produtos/antiga.jpg']);

        $data = ProdutoImagemService::reconciliarImagem([
            'nome' => 'PAO FRANCES KG',
            'imagem_arquivo' => null,
            'imagem_url' => null,
        ], $produto);

        $this->assertSame('/storage/produtos/antiga.jpg', $data['imagem']);
    }

    public function test_sem_arquivo_url_ou_registro_gera_null(): void
    {
        Storage::fake('public');

        $data = ProdutoImagemService::reconciliarImagem([
            'nome' => 'PAO FRANCES KG',
        ]);

        $this->assertNull($data['imagem']);
    }

    public function test_pagina_de_criacao_renderiza_o_formulario(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(CreateProduto::class)
            ->assertOk();
    }
}