<?php

namespace App\Http\Controllers\Api;

use App\Actions\Transacao\CriarTransacaoAction;
use App\Actions\Transacao\SimularImpactoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\SimularTransacaoRequest;
use App\Http\Requests\StoreTransacaoRequest;
use App\Models\Transacao;
use Illuminate\Http\JsonResponse;

class TransacaoController extends Controller
{
    public function __construct(
        private CriarTransacaoAction $criarAction,
        private SimularImpactoAction $simularAction,
    ) {}

    public function index(): JsonResponse
    {
        $transacoes = auth()->user()->transacoes()
            ->with(['categoria', 'conta', 'cartao', 'parcelas'])
            ->orderBy('data', 'desc')
            ->paginate(20);

        return response()->json($transacoes);
    }

    public function store(StoreTransacaoRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['user_id'] = auth()->id();

        $transacao = $this->criarAction->executar($data);

        return response()->json(
            $transacao->load(['categoria', 'conta', 'cartao', 'parcelas']),
            201,
        );
    }

    public function show(Transacao $transacao): JsonResponse
    {
        abort_if($transacao->user_id !== auth()->id(), 403);

        return response()->json($transacao->load(['categoria', 'conta', 'cartao', 'parcelas']));
    }

    public function simular(SimularTransacaoRequest $request): JsonResponse
    {
        $resultado = $this->simularAction->executar($request->validated());

        return response()->json($resultado);
    }
}
