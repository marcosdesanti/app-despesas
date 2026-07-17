<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Conta;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TransacaoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'conta_id' => Conta::factory(),
            'cartao_id' => null,
            'tipo' => fake()->randomElement(['receita', 'despesa']),
            'valor' => fake()->randomFloat(2, 10, 5000),
            'data' => fake()->dateTimeBetween('-3 months', 'now'),
            'categoria_id' => Categoria::factory(),
            'descricao' => fake()->sentence(3),
            'status' => 'pago',
            'recorrente' => false,
        ];
    }
}
