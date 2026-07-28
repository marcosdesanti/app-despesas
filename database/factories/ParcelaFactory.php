<?php

namespace Database\Factories;

use App\Models\Transacao;
use Illuminate\Database\Eloquent\Factories\Factory;

class ParcelaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'transacao_id' => Transacao::factory(),
            'numero_parcela' => 1,
            'total_parcelas' => 12,
            'valor' => fake()->randomFloat(2, 50, 500),
            'data_vencimento' => fake()->dateTimeBetween('now', '+1 year'),
        ];
    }
}
