<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cartoes_credito', function (Blueprint $table) {
            $table->foreignId('familia_id')->nullable()->constrained('familias')->nullOnDelete();
            $table->string('tipo')->default('individual');
            $table->foreignId('user_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('cartoes_credito', function (Blueprint $table) {
            $table->dropConstrainedForeignId('familia_id');
            $table->dropColumn('tipo');
        });
    }
};
