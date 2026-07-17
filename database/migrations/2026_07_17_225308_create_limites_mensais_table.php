<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('limites_mensais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('mes_referencia', 7);
            $table->decimal('valor_global', 12, 2);
            $table->string('status')->default('ativo');
            $table->timestamps();
            $table->unique(['user_id', 'mes_referencia']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('limites_mensais');
    }
};
