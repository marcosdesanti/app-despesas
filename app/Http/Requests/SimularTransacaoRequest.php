<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimularTransacaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo' => 'required|in:receita,despesa',
            'valor' => 'required|numeric|min:0.01',
        ];
    }
}
