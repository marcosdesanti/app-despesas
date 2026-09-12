<?php

use App\Http\Controllers\Api\AlertaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoriaController;
use App\Http\Controllers\Api\CompraController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\FaturaController;
use App\Http\Controllers\Api\LimitePessoalController;
use App\Http\Controllers\Api\ProjecaoController;
use App\Http\Controllers\Api\SaldoDisponivelController;
use App\Http\Controllers\Api\TransacaoController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::get('/dashboard', DashboardController::class);

    Route::get('/saldo-disponivel', SaldoDisponivelController::class);

    Route::get('/limite-pessoal', [LimitePessoalController::class, 'index']);
    Route::post('/limite-pessoal', [LimitePessoalController::class, 'store']);

    Route::get('/transacoes', [TransacaoController::class, 'index']);
    Route::post('/transacoes', [TransacaoController::class, 'store']);
    Route::get('/transacoes/{transacao}', [TransacaoController::class, 'show']);
    Route::post('/transacoes/simular', [TransacaoController::class, 'simular']);

    Route::get('/faturas', [FaturaController::class, 'index']);
    Route::get('/faturas/atual', [FaturaController::class, 'atual']);
    Route::get('/faturas/projetada', [FaturaController::class, 'projetada']);
    Route::get('/faturas/todas', [FaturaController::class, 'todas']);
    Route::get('/faturas/{fatura}', [FaturaController::class, 'show']);
    Route::post('/faturas/{fatura}/pagar', [FaturaController::class, 'pagar']);

    Route::get('/projecao', ProjecaoController::class);

    Route::get('/categorias', CategoriaController::class);
    Route::get('/categorias/arvore', [CategoriaController::class, 'arvore']);
    Route::post('/categorias/{categoria}/mover', [CategoriaController::class, 'mover']);

    Route::get('/alertas', AlertaController::class);

    // Compras e NFC-e
    Route::post('/compras/preview-nfce', [CompraController::class, 'previewNfce']);
    Route::get('/compras/preview/{token}', [CompraController::class, 'getPreview']);
    Route::post('/compras/confirmar', [CompraController::class, 'confirmar']);
    Route::get('/compras', [CompraController::class, 'index']);
    Route::get('/compras/{compra}', [CompraController::class, 'show']);
    Route::post('/compras', [CompraController::class, 'storeManual']);
});
