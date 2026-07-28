<?php

namespace Database\Factories;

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
            'icone' => null,
            'protegida' => false,
            'ordem' => 0,
            'is_sintetica' => false,
        ];
    }
}
