<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use Illuminate\Http\JsonResponse;

class CategoriaController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $categorias = Categoria::where(function ($q) {
            $q->whereNull('user_id')->orWhere('user_id', auth()->id());
        })->get();

        return response()->json($categorias);
    }
}
