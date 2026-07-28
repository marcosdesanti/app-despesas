<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLimiteMensalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mes_referencia' => 'required|date_format:Y-m',
            'valor_global' => 'required|numeric|min:0',
            'limites_categoria' => 'nullable|array',
            'limites_categoria.*.categoria_id' => 'required|exists:categorias,id',
            'limites_categoria.*.valor_limite' => 'required|numeric|min:0',
        ];
    }
}
