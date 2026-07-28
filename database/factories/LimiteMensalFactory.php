<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LimiteMensalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'mes_referencia' => now()->format('Y-m'),
            'valor_global' => fake()->randomFloat(2, 1000, 10000),
            'status' => 'ativo',
        ];
    }
}
