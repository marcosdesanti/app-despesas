<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Fatura;
use App\Services\FaturaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FaturaController extends Controller
{
    public function __construct(private FaturaService $faturaService) {}

    public function index(): JsonResponse
    {
        $user = auth()->user();
        $faturas = $this->faturaService->listarAbertas($user);

        return response()->json([
            'faturas' => $faturas->load('cartao.bandeira'),
        ]);
    }

    public function show(Fatura $fatura): JsonResponse
    {
        $this->authorizeView($fatura);

        return response()->json(
            $this->faturaService->detalhes($fatura)
        );
    }

    public function todas(): JsonResponse
    {
        $user = auth()->user();
        $faturas = $this->faturaService->listarTodas($user);

        return response()->json([
            'faturas' => $faturas->load('cartao.bandeira'),
        ]);
    }

    public function pagar(Request $request, Fatura $fatura): JsonResponse
    {
        $this->authorizeView($fatura);

        $validated = $request->validate([
            'valor_pago' => 'required|numeric|min:0',
            'data_pagamento' => 'nullable|date',
        ]);

        $fatura = $this->faturaService->registrarPagamento(
            $fatura,
            $validated['valor_pago'],
            $validated['data_pagamento'] ?? null,
        );

        return response()->json([
            'message' => 'Pagamento registrado com sucesso',
            'fatura' => $fatura->load('cartao.bandeira'),
        ]);
    }

    public function atual(): JsonResponse
    {
        $faturaAtual = $this->faturaService->obterFaturaAtual(auth()->user());

        return response()->json($faturaAtual);
    }

    public function projetada(): JsonResponse
    {
        $faturaFutura = $this->faturaService->obterFaturaFutura(auth()->user());

        return response()->json($faturaFutura);
    }

    private function authorizeView(Fatura $fatura): void
    {
        $user = auth()->user();
        $cartao = $fatura->cartao;

        $userIds = $cartao->users()->pluck('users.id');

        if (! $userIds->contains($user->id)) {
            abort(403, 'Acesso negado');
        }
    }
}
