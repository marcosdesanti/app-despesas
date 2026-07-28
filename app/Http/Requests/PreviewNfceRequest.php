<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PreviewNfceRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'chave_acesso' => 'required|string|size:44',
        ];
    }
}
