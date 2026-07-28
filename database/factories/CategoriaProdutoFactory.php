<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CategoriaProdutoFactory extends Factory
{
    protected $model = \App\Models\CategoriaProduto::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nome' => fake()->word(),
        ];
    }
}
