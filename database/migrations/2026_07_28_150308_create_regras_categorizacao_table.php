<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regras_categorizacao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('palavra_chave');
            $table->foreignId('categoria_produto_id')->constrained('categorias_produto')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['user_id', 'palavra_chave']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('regras_categorizacao');
    }
};
