<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    private array $categorias = [
        ['nome' => 'Salário', 'tipo' => 'receita', 'icone' => null],
        ['nome' => 'Freelance', 'tipo' => 'receita', 'icone' => null],
        ['nome' => 'Investimentos', 'tipo' => 'receita', 'icone' => null],
        ['nome' => 'Alimentação', 'tipo' => 'despesa', 'icone' => null],
        ['nome' => 'Transporte', 'tipo' => 'despesa', 'icone' => null],
        ['nome' => 'Moradia', 'tipo' => 'despesa', 'icone' => null],
        ['nome' => 'Saúde', 'tipo' => 'despesa', 'icone' => null],
        ['nome' => 'Lazer', 'tipo' => 'despesa', 'icone' => null],
        ['nome' => 'Educação', 'tipo' => 'despesa', 'icone' => null],
        ['nome' => 'Vestuário', 'tipo' => 'despesa', 'icone' => null],
        ['nome' => 'Assinaturas', 'tipo' => 'despesa', 'icone' => null],
        ['nome' => 'Cartão de Crédito', 'tipo' => 'despesa', 'icone' => null],
        ['nome' => 'Impostos', 'tipo' => 'despesa', 'icone' => null],
        ['nome' => 'Outros', 'tipo' => 'despesa', 'icone' => null],
    ];

    public function run(): void
    {
        foreach ($this->categorias as $categoria) {
            Categoria::create($categoria);
        }
    }
}
