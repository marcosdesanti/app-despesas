<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FaturaService;
use Illuminate\Http\JsonResponse;

class FaturaController extends Controller
{
    public function __construct(private FaturaService $faturaService) {}

    public function index(): JsonResponse
    {
        $faturaAtual = $this->faturaService->calcularFaturaAtual(auth()->user());
        return response()->json($faturaAtual);
    }

    public function projetada(): JsonResponse
    {
        $faturaFutura = $this->faturaService->calcularFaturaFutura(auth()->user());
        return response()->json($faturaFutura);
    }
}
