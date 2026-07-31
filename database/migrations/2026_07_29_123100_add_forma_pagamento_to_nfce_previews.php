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
        Schema::table('nfce_previews', function (Blueprint $table) {
            $table->string('forma_pagamento')->nullable()->after('valor_total');
        });
    }

    public function down(): void
    {
        Schema::table('nfce_previews', function (Blueprint $table) {
            $table->dropColumn('forma_pagamento');
        });
    }
};
