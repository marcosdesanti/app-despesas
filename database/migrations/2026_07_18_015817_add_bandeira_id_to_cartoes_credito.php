<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cartoes_credito', function (Blueprint $table) {
            $table->foreignId('bandeira_id')->nullable()->constrained('bandeiras')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cartoes_credito', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bandeira_id');
        });
    }
};
