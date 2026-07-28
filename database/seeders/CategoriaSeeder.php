<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\TipoCategoria;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    public function run(): void
    {
        $receitas = TipoCategoria::where('slug', 'receita')->first();
        $despesas = TipoCategoria::where('slug', 'despesa')->first();
        $investimentos = TipoCategoria::where('slug', 'investimento')->first();

        $ordem = 0;

        $receitasRoot = Categoria::create([
            'nome' => 'Receitas', 'tipo_categoria_id' => $receitas->id, 'icone' => 'arrow-trending-up',
            'cor' => '#10b981', 'protegida' => true, 'ordem' => $ordem++, 'is_sintetica' => true,
        ]);

        Categoria::create(['nome' => 'Salário', 'tipo_categoria_id' => $receitas->id, 'icone' => 'briefcase', 'cor' => '#22c55e', 'ordem' => 0, 'parent_id' => $receitasRoot->id]);
        Categoria::create(['nome' => 'Freelance', 'tipo_categoria_id' => $receitas->id, 'icone' => 'code-bracket', 'cor' => '#14b8a6', 'ordem' => 1, 'parent_id' => $receitasRoot->id]);

        $despesasRoot = Categoria::create([
            'nome' => 'Despesas', 'tipo_categoria_id' => $despesas->id, 'icone' => 'shopping-cart',
            'cor' => '#ef4444', 'protegida' => true, 'ordem' => $ordem++, 'is_sintetica' => true,
        ]);

        $subOrdem = 0;
        $residencia = Categoria::create([
            'nome' => 'Residência', 'tipo_categoria_id' => $despesas->id, 'icone' => 'home',
            'cor' => '#f97316', 'ordem' => $subOrdem++, 'parent_id' => $despesasRoot->id, 'is_sintetica' => true,
        ]);

        Categoria::create(['nome' => 'Aluguel', 'tipo_categoria_id' => $despesas->id, 'icone' => 'building-storefront', 'cor' => '#f59e0b', 'ordem' => 0, 'parent_id' => $residencia->id]);
        Categoria::create(['nome' => 'Condomínio', 'tipo_categoria_id' => $despesas->id, 'icone' => 'building-storefront', 'cor' => '#f59e0b', 'ordem' => 1, 'parent_id' => $residencia->id]);
        Categoria::create(['nome' => 'Água', 'tipo_categoria_id' => $despesas->id, 'icone' => 'cloud', 'cor' => '#0ea5e9', 'ordem' => 2, 'parent_id' => $residencia->id]);
        Categoria::create(['nome' => 'Luz', 'tipo_categoria_id' => $despesas->id, 'icone' => 'bolt', 'cor' => '#eab308', 'ordem' => 3, 'parent_id' => $residencia->id]);
        Categoria::create(['nome' => 'Internet', 'tipo_categoria_id' => $despesas->id, 'icone' => 'wifi', 'cor' => '#0ea5e9', 'ordem' => 4, 'parent_id' => $residencia->id]);

        $manutencao = Categoria::create([
            'nome' => 'Manutenção Residencial', 'tipo_categoria_id' => $despesas->id, 'icone' => 'wrench',
            'cor' => '#f59e0b', 'ordem' => 5, 'parent_id' => $residencia->id, 'is_sintetica' => true,
        ]);

        Categoria::create(['nome' => 'Pinturas', 'tipo_categoria_id' => $despesas->id, 'icone' => 'paint-brush', 'cor' => '#f97316', 'ordem' => 0, 'parent_id' => $manutencao->id]);
        Categoria::create(['nome' => 'Hidráulica', 'tipo_categoria_id' => $despesas->id, 'icone' => 'sparkles', 'cor' => '#0ea5e9', 'ordem' => 1, 'parent_id' => $manutencao->id]);
        Categoria::create(['nome' => 'Elétrica', 'tipo_categoria_id' => $despesas->id, 'icone' => 'bolt', 'cor' => '#eab308', 'ordem' => 2, 'parent_id' => $manutencao->id]);
        Categoria::create(['nome' => 'Telhados', 'tipo_categoria_id' => $despesas->id, 'icone' => 'home', 'cor' => '#f59e0b', 'ordem' => 3, 'parent_id' => $manutencao->id]);

        $familia = Categoria::create([
            'nome' => 'Família', 'tipo_categoria_id' => $despesas->id, 'icone' => 'users',
            'cor' => '#f43f5e', 'ordem' => $subOrdem++, 'parent_id' => $despesasRoot->id, 'is_sintetica' => true,
        ]);

        Categoria::create(['nome' => 'Mercado', 'tipo_categoria_id' => $despesas->id, 'icone' => 'shopping-cart', 'cor' => '#10b981', 'ordem' => 0, 'parent_id' => $familia->id]);
        Categoria::create(['nome' => 'Farmácia', 'tipo_categoria_id' => $despesas->id, 'icone' => 'plus-circle', 'cor' => '#ec4899', 'ordem' => 1, 'parent_id' => $familia->id]);
        Categoria::create(['nome' => 'Plano de Saúde', 'tipo_categoria_id' => $despesas->id, 'icone' => 'heart', 'cor' => '#ef4444', 'ordem' => 2, 'parent_id' => $familia->id]);
        Categoria::create(['nome' => 'Educação', 'tipo_categoria_id' => $despesas->id, 'icone' => 'book-open', 'cor' => '#8b5cf6', 'ordem' => 3, 'parent_id' => $familia->id]);
        Categoria::create(['nome' => 'Lazer em Família', 'tipo_categoria_id' => $despesas->id, 'icone' => 'film', 'cor' => '#9333ea', 'ordem' => 4, 'parent_id' => $familia->id]);
        Categoria::create(['nome' => 'Transporte', 'tipo_categoria_id' => $despesas->id, 'icone' => 'map-pin', 'cor' => '#0ea5e9', 'ordem' => 5, 'parent_id' => $familia->id]);
        Categoria::create(['nome' => 'Alimentação', 'tipo_categoria_id' => $despesas->id, 'icone' => 'cake', 'cor' => '#d946ef', 'ordem' => 6, 'parent_id' => $familia->id]);

        $pessoal = Categoria::create([
            'nome' => 'Pessoal', 'tipo_categoria_id' => $despesas->id, 'icone' => 'user',
            'cor' => '#6366f1', 'ordem' => $subOrdem++, 'parent_id' => $despesasRoot->id, 'is_sintetica' => true,
        ]);

        Categoria::create(['nome' => 'Vestuário', 'tipo_categoria_id' => $despesas->id, 'icone' => 'tag', 'cor' => '#3b82f6', 'ordem' => 0, 'parent_id' => $pessoal->id]);
        Categoria::create(['nome' => 'Cuidados Pessoais', 'tipo_categoria_id' => $despesas->id, 'icone' => 'sparkles', 'cor' => '#8b5cf6', 'ordem' => 1, 'parent_id' => $pessoal->id]);
        Categoria::create(['nome' => 'Assinaturas Pessoais', 'tipo_categoria_id' => $despesas->id, 'icone' => 'musical-note', 'cor' => '#9333ea', 'ordem' => 2, 'parent_id' => $pessoal->id]);
        Categoria::create(['nome' => 'Lazer Pessoal', 'tipo_categoria_id' => $despesas->id, 'icone' => 'ticket', 'cor' => '#6366f1', 'ordem' => 3, 'parent_id' => $pessoal->id]);
        Categoria::create(['nome' => 'Combustível', 'tipo_categoria_id' => $despesas->id, 'icone' => 'truck', 'cor' => '#3b82f6', 'ordem' => 4, 'parent_id' => $pessoal->id]);

        $geral = Categoria::create([
            'nome' => 'Geral', 'tipo_categoria_id' => $despesas->id, 'icone' => 'ellipsis-horizontal',
            'cor' => '#64748b', 'protegida' => true, 'ordem' => $ordem++, 'is_sintetica' => true,
        ]);

        Categoria::create(['nome' => 'Impostos', 'tipo_categoria_id' => $despesas->id, 'icone' => 'document-text', 'cor' => '#6b7280', 'ordem' => 0, 'parent_id' => $geral->id]);
        Categoria::create(['nome' => 'Seguros', 'tipo_categoria_id' => $despesas->id, 'icone' => 'shield-check', 'cor' => '#64748b', 'ordem' => 1, 'parent_id' => $geral->id]);
        Categoria::create(['nome' => 'Cartão de Crédito', 'tipo_categoria_id' => $despesas->id, 'icone' => 'credit-card', 'cor' => '#64748b', 'ordem' => 2, 'parent_id' => $geral->id]);
        Categoria::create(['nome' => 'Outros', 'tipo_categoria_id' => $despesas->id, 'icone' => 'ellipsis-horizontal', 'cor' => '#6b7280', 'ordem' => 3, 'parent_id' => $geral->id]);

        // Root Investimentos
        Categoria::create([
            'nome' => 'Investimentos', 'tipo_categoria_id' => $investimentos->id, 'icone' => 'chart-bar',
            'cor' => '#06b6d4', 'protegida' => true, 'ordem' => $ordem++, 'is_sintetica' => true,
        ]);
    }
}
