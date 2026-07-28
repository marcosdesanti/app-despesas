<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AlertaService;
use Illuminate\Http\JsonResponse;

class AlertaController extends Controller
{
    public function __construct(private AlertaService $alertaService) {}

    public function __invoke(): JsonResponse
    {
        $alertas = $this->alertaService->verificar(auth()->user());

        return response()->json($alertas);
    }
}
