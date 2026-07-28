<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transacoes', function (Blueprint $table) {
            $table->foreignId('membro_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tipo_gasto')->default('individual');
            $table->foreignId('conta_id')->nullable()->change();
            $table->foreignId('cartao_id')->nullable()->change();
            $table->foreignId('categoria_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('transacoes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('membro_id');
            $table->dropColumn('tipo_gasto');
        });
    }
};
