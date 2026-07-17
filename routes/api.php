<?php

use App\Http\Controllers\Api\AlertaController;
use App\Http\Controllers\Api\CategoriaController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\FaturaController;
use App\Http\Controllers\Api\LimitePessoalController;
use App\Http\Controllers\Api\ProjecaoController;
use App\Http\Controllers\Api\SaldoDisponivelController;
use App\Http\Controllers\Api\TransacaoController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/dashboard', DashboardController::class);

    Route::get('/saldo-disponivel', SaldoDisponivelController::class);

    Route::get('/limite-pessoal', [LimitePessoalController::class, 'index']);
    Route::post('/limite-pessoal', [LimitePessoalController::class, 'store']);

    Route::get('/transacoes', [TransacaoController::class, 'index']);
    Route::post('/transacoes', [TransacaoController::class, 'store']);
    Route::get('/transacoes/{transacao}', [TransacaoController::class, 'show']);
    Route::post('/transacoes/simular', [TransacaoController::class, 'simular']);

    Route::get('/faturas', [FaturaController::class, 'index']);
    Route::get('/faturas/projetada', [FaturaController::class, 'projetada']);

    Route::get('/projecao', ProjecaoController::class);

    Route::get('/categorias', CategoriaController::class);

    Route::get('/alertas', AlertaController::class);
});
