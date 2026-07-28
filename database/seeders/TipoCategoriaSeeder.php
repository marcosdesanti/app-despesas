<?php

namespace Database\Seeders;

use App\Models\TipoCategoria;
use Illuminate\Database\Seeder;

class TipoCategoriaSeeder extends Seeder
{
    public function run(): void
    {
        TipoCategoria::create(['nome' => 'Receitas', 'slug' => 'receita', 'descricao' => 'Categorias de receitas/ganhos', 'protegido' => true, 'ordem' => 0]);
        TipoCategoria::create(['nome' => 'Despesas', 'slug' => 'despesa', 'descricao' => 'Categorias de despesas/gastos', 'protegido' => true, 'ordem' => 1]);
        TipoCategoria::create(['nome' => 'Investimentos', 'slug' => 'investimento', 'descricao' => 'Categorias de investimentos (gerenciamento)', 'protegido' => true, 'ordem' => 2]);
    }
}
