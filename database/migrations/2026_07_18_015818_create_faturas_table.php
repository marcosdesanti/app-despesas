<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faturas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cartao_id')->constrained('cartoes_credito')->cascadeOnDelete();
            $table->tinyInteger('mes');
            $table->integer('ano');
            $table->date('data_fechamento');
            $table->date('data_vencimento');
            $table->decimal('valor_total', 12, 2)->default(0);
            $table->decimal('valor_pago', 12, 2)->default(0);
            $table->date('data_pagamento')->nullable();
            $table->string('status')->default('aberta');
            $table->timestamps();

            $table->unique(['cartao_id', 'mes', 'ano']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faturas');
    }
};
