<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ProjecaoService;
use Illuminate\Http\JsonResponse;

class ProjecaoController extends Controller
{
    public function __construct(private ProjecaoService $projecaoService) {}

    public function __invoke(): JsonResponse
    {
        $meses = (int) request('meses', 6);
        $projecao = $this->projecaoService->projetar(auth()->user(), min($meses, 12));

        return response()->json($projecao);
    }
}
