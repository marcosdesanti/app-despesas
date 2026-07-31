<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\ConfirmarCompraRequest;
use App\Http\Requests\PreviewNfceRequest;
use App\Jobs\FetchNfceXmlJob;
use App\Models\Compra;
use App\Models\NfcePreview;
use App\Services\Nfce\ConfirmarCompraService;
use App\Services\Nfce\NfceFetchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;

class CompraController extends Controller
{
    public function __construct(
        private ConfirmarCompraService $confirmarService,
    ) {}

    public function previewNfce(PreviewNfceRequest $request): JsonResponse
    {
        $token = (string) Str::uuid();

        $url = NfceFetchService::buildUrlFromChave($request->chave_acesso);

        NfcePreview::create([
            'user_id' => $request->user()->id,
            'token' => $token,
            'chave_acesso' => $request->chave_acesso,
            'estabelecimento_json' => [],
            'itens_json' => [],
            'data_expiracao' => now()->addMinutes(30),
            'status' => 'pending',
        ]);

        FetchNfceXmlJob::dispatch(
            $request->user()->id,
            $url,
            $token,
        );

        return response()->json(['token' => $token], 202);
    }

    public function getPreview(string $token): JsonResponse
    {
        $preview = NfcePreview::where('token', $token)
            ->where('user_id', request()->user()->id)
            ->first();

        if (!$preview) {
            return response()->json(['message' => 'Preview não encontrado.'], 404);
        }

        if ($preview->isExpired() && $preview->status !== 'used') {
            $preview->update(['status' => 'expired']);
        }

        return response()->json([
            'token' => $preview->token,
            'status' => $preview->status,
            'estabelecimento' => $preview->estabelecimento_json,
            'itens' => $preview->itens_json,
            'valor_total' => (float) $preview->valor_total,
            'data_expiracao' => $preview->data_expiracao->toIso8601String(),
            'error_message' => $preview->error_message,
        ]);
    }

    public function confirmar(ConfirmarCompraRequest $request): JsonResponse
    {
        try {
            $compra = $this->confirmarService->confirmar(
                $request->user(),
                $request->token,
                $request->validated(),
            );
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json($compra->toArray(), 201);
    }

    public function index(): JsonResponse
    {
        $compras = Compra::with(['estabelecimento', 'itens.produto'])
            ->where('user_id', request()->user()->id)
            ->orderBy('data_compra', 'desc')
            ->get();

        return response()->json($compras);
    }

    public function show(Compra $compra): JsonResponse
    {
        if ($compra->user_id !== request()->user()->id) {
            return response()->json(['message' => 'Não autorizado.'], 403);
        }

        $compra->load(['estabelecimento', 'itens.produto', 'transacao']);

        return response()->json($compra);
    }

    public function storeManual(ConfirmarCompraRequest $request): JsonResponse
    {
        $compra = Compra::create([
            'user_id' => $request->user()->id,
            'estabelecimento_id' => $request->estabelecimento_id,
            'data_compra' => $request->data_compra ?? now(),
            'valor_total' => $request->valor_total,
        ]);

        $compra->load(['estabelecimento', 'itens.produto']);

        return response()->json($compra, 201);
    }
}
