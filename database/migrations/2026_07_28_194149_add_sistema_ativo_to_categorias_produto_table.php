<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('categorias_produto', function (Blueprint $table) {
            $table->boolean('sistema')->default(false)->after('cor');
            $table->boolean('ativo')->default(true)->after('sistema');
        });
    }

    public function down(): void
    {
        Schema::table('categorias_produto', function (Blueprint $table) {
            $table->dropColumn(['sistema', 'ativo']);
        });
    }
};
