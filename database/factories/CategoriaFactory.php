<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CategoriaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => null,
            'nome' => fake()->randomElement([
                'Alimentação', 'Transporte', 'Moradia', 'Saúde',
                'Lazer', 'Educação', 'Vestuário', 'Assinaturas',
            ]),
            'tipo' => 'despesa',
            'icone' => null,
        ];
    }
}
