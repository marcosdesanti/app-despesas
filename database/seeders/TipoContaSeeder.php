<?php

namespace Database\Seeders;

use App\Models\TipoConta;
use Illuminate\Database\Seeder;

class TipoContaSeeder extends Seeder
{
    public function run(): void
    {
        TipoConta::create(['nome' => 'Familiar', 'slug' => 'familiar', 'icone' => 'users', 'descricao' => 'Conta compartilhada pela família', 'sistema' => true, 'permite_agrupamento' => true]);
        TipoConta::create(['nome' => 'Caixa', 'slug' => 'caixa', 'icone' => 'banknotes', 'descricao' => 'Dinheiro em espécie', 'sistema' => true, 'permite_agrupamento' => false]);
        TipoConta::create(['nome' => 'Conta Corrente', 'slug' => 'conta-corrente', 'icone' => 'credit-card', 'descricao' => 'Conta bancária corrente', 'sistema' => true, 'permite_agrupamento' => true]);
        TipoConta::create(['nome' => 'Investimentos', 'slug' => 'investimentos', 'icone' => 'chart-bar', 'descricao' => 'Conta de investimentos', 'sistema' => true, 'permite_agrupamento' => false]);
        TipoConta::create(['nome' => 'Outros', 'slug' => 'outros', 'icone' => 'ellipsis-horizontal', 'descricao' => 'Outros tipos de conta', 'sistema' => true, 'permite_agrupamento' => false]);
    }
}
