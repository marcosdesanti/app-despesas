<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class NfcePreviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'token' => (string) Str::uuid(),
            'estabelecimento_json' => [
                'cnpj' => fake()->numerify('##.###.###/####-##'),
                'nome' => 'SUPERMERCADO ' . fake()->company(),
                'endereco' => fake()->streetAddress(),
            ],
            'itens_json' => [
                [
                    'ean' => '7891000100101',
                    'nome' => 'ARROZ TIO JOAO 5KG',
                    'quantidade' => 1,
                    'valor_unitario' => 25.90,
                    'valor_total' => 25.90,
                ],
            ],
            'chave_acesso' => fake()->numerify('352006###########55##00##########115151##########'),
            'valor_total' => 125.40,
            'data_expiracao' => now()->addMinutes(30),
            'status' => 'completed',
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => 'pending']);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'status' => 'expired',
            'data_expiracao' => now()->subMinute(),
        ]);
    }
}
