<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLimiteMensalRequest;
use App\Models\LimiteMensal;
use App\Services\LimitePessoalService;
use Illuminate\Http\JsonResponse;

class LimitePessoalController extends Controller
{
    public function __construct(private LimitePessoalService $limiteService) {}

    public function index(): JsonResponse
    {
        $limite = $this->limiteService->calcular(auth()->user());

        return response()->json($limite->toArray());
    }

    public function store(StoreLimiteMensalRequest $request): JsonResponse
    {
        $user = auth()->user();
        $data = $request->validated();

        $limite = LimiteMensal::updateOrCreate(
            ['user_id' => $user->id, 'mes_referencia' => $data['mes_referencia']],
            ['valor_global' => $data['valor_global'], 'status' => 'ativo'],
        );

        if (isset($data['limites_categoria'])) {
            $limite->limitesCategoria()->delete();
            foreach ($data['limites_categoria'] as $lc) {
                $limite->limitesCategoria()->create($lc);
            }
        }

        return response()->json($limite->load('limitesCategoria'), 201);
    }
}
