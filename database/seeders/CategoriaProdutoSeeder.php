<?php

namespace Database\Seeders;

use App\Models\CategoriaProduto;
use App\Models\User;
use Illuminate\Database\Seeder;

class CategoriaProdutoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::first();

        if (! $admin) {
            return;
        }

        CategoriaProduto::create([
            'user_id' => $admin->id,
            'nome' => 'Geral',
            'icone' => 'heroicon-o-cube',
            'cor' => '#6B7280',
            'sistema' => true,
            'ativo' => true,
        ]);

        $categorias = [
            ['nome' => 'Alimentos', 'icone' => 'heroicon-o-shopping-bag', 'cor' => '#EF4444'],
            ['nome' => 'Bebidas', 'icone' => 'heroicon-o-beaker', 'cor' => '#3B82F6'],
            ['nome' => 'Limpeza', 'icone' => 'heroicon-o-sparkles', 'cor' => '#10B981'],
            ['nome' => 'Higiene Pessoal', 'icone' => 'heroicon-o-user', 'cor' => '#8B5CF6'],
            ['nome' => 'Hortifrúti', 'icone' => 'heroicon-o-leaf', 'cor' => '#22C55E'],
            ['nome' => 'Carnes', 'icone' => 'heroicon-o-no-symbol', 'cor' => '#DC2626'],
            ['nome' => 'Laticínios', 'icone' => 'heroicon-o-cube', 'cor' => '#F59E0B'],
            ['nome' => 'Padaria', 'icone' => 'heroicon-o-cube', 'cor' => '#D97706'],
            ['nome' => 'Bazar', 'icone' => 'heroicon-o-cube', 'cor' => '#6366F1'],
            ['nome' => 'Congelados', 'icone' => 'heroicon-o-snowflake', 'cor' => '#06B6D4'],
        ];

        foreach ($categorias as $categoria) {
            CategoriaProduto::create([
                'user_id' => $admin->id,
                'sistema' => false,
                'ativo' => true,
                ...$categoria,
            ]);
        }
    }
}
