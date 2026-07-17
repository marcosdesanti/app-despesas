<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AlertaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'tipo' => fake()->randomElement(['limite_proximo', 'saldo_negativo', 'fatura_elevada']),
            'ativo' => true,
            'config' => null,
        ];
    }
}
