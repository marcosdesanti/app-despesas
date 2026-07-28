<?php

namespace App\Http\Requests;

use App\Models\Categoria;
use Illuminate\Foundation\Http\FormRequest;

class StoreTransacaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'conta_id' => 'nullable|exists:contas,id',
            'cartao_id' => 'nullable|exists:cartoes_credito,id',
            'tipo' => 'required|in:receita,despesa',
            'valor' => 'required|numeric|min:0.01',
            'data' => 'nullable|date',
            'categoria_id' => [
                'nullable',
                'exists:categorias,id',
                function ($attribute, $value, $fail) {
                    if ($value) {
                        $cat = Categoria::find($value);
                        if ($cat && $cat->isSintetica()) {
                            $fail('Categorias sintéticas (com subcategorias) não podem receber lançamentos.');
                        }
                    }
                },
            ],
            'descricao' => 'nullable|string|max:255',
            'parcelas' => 'nullable|integer|min:1|max:120',
            'recorrente' => 'nullable|boolean',
        ];
    }
}
