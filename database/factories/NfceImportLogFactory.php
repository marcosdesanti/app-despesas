<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class NfceImportLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'token' => (string) Str::uuid(),
            'url' => 'https://www.nfce.fazenda.sp.gov.br/NFCeConsultaPublica/Paginas/ConsultaQRCode.aspx?p=' . Str::random(44),
            'status' => 'completed',
            'response_data' => [
                'estabelecimento' => ['cnpj' => '68232065000600', 'nome' => 'Teste Ltda'],
                'itens' => [
                    ['nome' => 'Produto 1', 'quantidade' => 1, 'valor_unitario' => 10.0, 'valor_total' => 10.0],
                ],
                'valor_total' => 10.0,
            ],
            'log_lines' => [
                ['level' => 'info', 'message' => 'Iniciando importação', 'created_at' => now()->toIso8601String()],
                ['level' => 'info', 'message' => 'Importação concluída', 'created_at' => now()->toIso8601String()],
            ],
            'duration_ms' => 1500,
            'error_message' => null,
        ];
    }

    public function processing(): static
    {
        return $this->state(['status' => 'processing']);
    }

    public function errored(): static
    {
        return $this->state([
            'status' => 'error',
            'response_data' => null,
            'error_message' => 'Erro simulado',
            'log_lines' => [
                ['level' => 'info', 'message' => 'Iniciando importação', 'created_at' => now()->toIso8601String()],
                ['level' => 'error', 'message' => 'Erro simulado', 'created_at' => now()->toIso8601String()],
            ],
        ]);
    }
}
