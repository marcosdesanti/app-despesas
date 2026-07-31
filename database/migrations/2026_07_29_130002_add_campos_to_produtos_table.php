<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->foreignId('ultimo_estabelecimento_id')->nullable()->constrained('estabelecimentos')->nullOnDelete()->after('categoria_produto_id');
            $table->decimal('ultimo_preco', 10, 2)->nullable()->after('ultimo_estabelecimento_id');
            $table->date('ultima_compra_data')->nullable()->after('ultimo_preco');
        });
    }

    public function down(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->dropForeign(['ultimo_estabelecimento_id']);
            $table->dropColumn(['ultimo_estabelecimento_id', 'ultimo_preco', 'ultima_compra_data']);
        });
    }
};
