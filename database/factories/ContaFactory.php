<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nome' => fake()->randomElement(['Conta Corrente', 'Conta Poupança', 'Conta Salário']),
            'saldo_atual' => fake()->randomFloat(2, -1000, 10000),
        ];
    }
}
