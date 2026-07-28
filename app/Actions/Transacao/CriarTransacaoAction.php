<?php

namespace App\Actions\Transacao;

use App\Models\Categoria;
use App\Models\Transacao;
use Illuminate\Validation\ValidationException;

class CriarTransacaoAction
{
    public function executar(array $data): Transacao
    {
        if (isset($data['categoria_id'])) {
            $cat = Categoria::find($data['categoria_id']);
            if ($cat && $cat->isSintetica()) {
                throw ValidationException::withMessages([
                    'categoria_id' => 'Categorias sintéticas (com subcategorias) não podem receber lançamentos.',
                ]);
            }
        }

        $transacao = Transacao::create([
            'user_id' => $data['user_id'],
            'conta_id' => $data['conta_id'] ?? null,
            'cartao_id' => $data['cartao_id'] ?? null,
            'tipo' => $data['tipo'],
            'valor' => $data['valor'],
            'data' => $data['data'] ?? now()->toDateString(),
            'categoria_id' => $data['categoria_id'] ?? null,
            'descricao' => $data['descricao'] ?? null,
            'status' => $data['status'] ?? (($data['cartao_id'] ?? null) ? 'pendente' : 'pago'),
            'recorrente' => $data['recorrente'] ?? false,
        ]);

        if (isset($data['parcelas']) && $data['parcelas'] > 1) {
            $valorParcela = $data['valor'] / $data['parcelas'];
            for ($i = 1; $i <= $data['parcelas']; $i++) {
                $transacao->parcelas()->create([
                    'numero_parcela' => $i,
                    'total_parcelas' => $data['parcelas'],
                    'valor' => $valorParcela,
                    'data_vencimento' => now()->addMonths($i - 1)->toDateString(),
                ]);
            }
        }

        return $transacao->fresh(['parcelas', 'cartao', 'conta', 'categoria']);
    }
}
