<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('conta_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('cartao_id')->nullable()->constrained('cartoes_credito')->nullOnDelete();
            $table->string('tipo');
            $table->decimal('valor', 12, 2);
            $table->date('data');
            $table->foreignId('categoria_id')->nullable()->constrained()->nullOnDelete();
            $table->string('descricao')->nullable();
            $table->string('status')->default('pago');
            $table->boolean('recorrente')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transacoes');
    }
};
