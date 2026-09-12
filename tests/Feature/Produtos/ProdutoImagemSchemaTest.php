<?php

namespace Tests\Feature\Produtos;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProdutoImagemSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_tabela_produtos_tem_coluna_imagem_nullable(): void
    {
        $this->assertTrue(Schema::hasColumn('produtos', 'imagem'));

        $column = Schema::getColumns('produtos');
        $coluna = collect($column)->firstWhere('name', 'imagem');

        $this->assertNotNull($coluna);
        $this->assertTrue($coluna['nullable']);
    }
}