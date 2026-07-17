<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CartaoCreditoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nome' => fake()->randomElement(['Nubank', 'Inter', 'Santander', 'C6 Bank']),
            'limite' => fake()->randomFloat(2, 1000, 20000),
            'dia_fechamento' => fake()->numberBetween(1, 28),
            'dia_vencimento' => fake()->numberBetween(5, 28),
        ];
    }
}
