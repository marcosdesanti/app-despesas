<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contas', function (Blueprint $table) {
            $table->foreignId('tipo_conta_id')->nullable()->constrained('tipos_conta')->nullOnDelete();
        });

        Schema::table('contas', function (Blueprint $table) {
            $table->dropColumn('tipo');
        });

        Schema::table('cartoes_credito', function (Blueprint $table) {
            $table->dropColumn('tipo');
        });
    }

    public function down(): void
    {
        Schema::table('contas', function (Blueprint $table) {
            $table->string('tipo')->default('individual');
        });

        Schema::table('contas', function (Blueprint $table) {
            $table->dropForeign(['tipo_conta_id']);
            $table->dropColumn('tipo_conta_id');
        });

        Schema::table('cartoes_credito', function (Blueprint $table) {
            $table->string('tipo')->default('individual');
        });
    }
};
