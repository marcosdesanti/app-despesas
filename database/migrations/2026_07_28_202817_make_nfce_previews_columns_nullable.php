<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nfce_previews', function (Blueprint $table) {
            $table->json('estabelecimento_json')->nullable()->change();
            $table->json('itens_json')->nullable()->change();
            $table->decimal('valor_total', 10, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('nfce_previews', function (Blueprint $table) {
            $table->json('estabelecimento_json')->nullable(false)->change();
            $table->json('itens_json')->nullable(false)->change();
            $table->decimal('valor_total', 10, 2)->nullable(false)->change();
        });
    }
};
