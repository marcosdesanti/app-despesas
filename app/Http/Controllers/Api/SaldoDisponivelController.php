<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SaldoDisponivelService;
use Illuminate\Http\JsonResponse;

class SaldoDisponivelController extends Controller
{
    public function __construct(private SaldoDisponivelService $saldoService) {}

    public function __invoke(): JsonResponse
    {
        $saldo = $this->saldoService->calcular(auth()->user());

        return response()->json($saldo->toArray());
    }
}
