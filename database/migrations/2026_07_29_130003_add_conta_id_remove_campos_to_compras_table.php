<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->dropColumn(['desconto', 'forma_pagamento']);
        });

        Schema::table('compras', function (Blueprint $table) {
            $table->foreignId('conta_id')->nullable()->constrained()->nullOnDelete()->after('estabelecimento_id');
        });
    }

    public function down(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->dropForeign(['conta_id']);
            $table->dropColumn('conta_id');
        });

        Schema::table('compras', function (Blueprint $table) {
            $table->decimal('desconto', 10, 2)->default(0);
            $table->string('forma_pagamento')->nullable();
        });
    }
};
