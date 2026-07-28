<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cartoes_credito', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nome');
            $table->decimal('limite', 12, 2);
            $table->integer('dia_fechamento');
            $table->integer('dia_vencimento');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cartoes_credito');
    }
};
