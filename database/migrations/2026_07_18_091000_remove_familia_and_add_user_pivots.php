<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Create pivot tables
        Schema::create('conta_user', function (Blueprint $table) {
            $table->foreignId('conta_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['conta_id', 'user_id']);
        });

        Schema::create('cartao_user', function (Blueprint $table) {
            $table->foreignId('cartao_id')->constrained('cartoes_credito')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['cartao_id', 'user_id']);
        });

        // Migrate existing contas data to pivot
        DB::table('contas')->whereNotNull('user_id')->orderBy('id')->each(function ($conta) {
            DB::table('conta_user')->insert([
                'conta_id' => $conta->id,
                'user_id' => $conta->user_id,
            ]);
        });

        // Migrate existing cartoes_credito data to pivot
        DB::table('cartoes_credito')->whereNotNull('user_id')->orderBy('id')->each(function ($cartao) {
            DB::table('cartao_user')->insert([
                'cartao_id' => $cartao->id,
                'user_id' => $cartao->user_id,
            ]);
        });

        // Drop foreign keys and columns in same callback so SQLite table
        // recreation handles everything in one pass
        Schema::table('contas', function (Blueprint $table) {
            $table->dropForeign(['familia_id']);
            $table->dropForeign(['user_id']);
            $table->dropColumn('familia_id');
            $table->dropColumn('user_id');
        });

        Schema::table('cartoes_credito', function (Blueprint $table) {
            $table->dropForeign(['familia_id']);
            $table->dropForeign(['user_id']);
            $table->dropColumn('familia_id');
            $table->dropColumn('user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['familia_id']);
            $table->dropColumn('familia_id');
        });

        Schema::table('transacoes', function (Blueprint $table) {
            $table->dropForeign(['membro_id']);
            $table->dropColumn('membro_id');
            $table->dropColumn('tipo_gasto');
        });

        Schema::dropIfExists('familias');
    }

    public function down(): void
    {
        // Recreate familias table
        Schema::create('familias', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->timestamps();
        });

        // Restore columns
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('familia_id')->nullable()->constrained('familias')->nullOnDelete();
        });

        Schema::table('contas', function (Blueprint $table) {
            $table->foreignId('familia_id')->nullable()->constrained('familias')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::table('cartoes_credito', function (Blueprint $table) {
            $table->foreignId('familia_id')->nullable()->constrained('familias')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::table('transacoes', function (Blueprint $table) {
            $table->foreignId('membro_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tipo_gasto')->nullable();
        });

        Schema::dropIfExists('cartao_user');
        Schema::dropIfExists('conta_user');
    }
};
