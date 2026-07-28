<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmarCompraRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'token' => 'required|uuid',
            'vincular_despesa' => 'boolean',
            'conta_id' => 'nullable|integer|exists:contas,id|prohibited_with:cartao_id',
            'cartao_id' => 'nullable|integer|exists:cartoes_credito,id|prohibited_with:conta_id',
            'parcelas' => 'nullable|integer|min:1|max:48',
            'categorias_produtos' => 'array',
            'categorias_produtos.*' => 'integer|exists:categorias_produto,id',
        ];
    }
}
