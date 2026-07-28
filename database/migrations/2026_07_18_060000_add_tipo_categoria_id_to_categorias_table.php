<?php

use App\Models\TipoCategoria;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categorias', function (Blueprint $table) {
            $table->foreignId('tipo_categoria_id')->nullable()->constrained('tipos_categoria')->nullOnDelete();
            $table->boolean('is_sintetica')->default(false);
        });

        // Migrate existing tipo strings to FK
        $receitas = TipoCategoria::where('slug', 'receita')->first();
        $despesas = TipoCategoria::where('slug', 'despesa')->first();

        if ($receitas) {
            DB::table('categorias')->where('tipo', 'receita')->update(['tipo_categoria_id' => $receitas->id]);
        }
        if ($despesas) {
            DB::table('categorias')->where('tipo', 'despesa')->update(['tipo_categoria_id' => $despesas->id]);
        }

        // Mark root categories as sintéticas
        DB::table('categorias')->whereNull('parent_id')->update(['is_sintetica' => true]);

        // Mark any category with children as sintética
        $parentIds = DB::table('categorias')->whereNotNull('parent_id')->distinct()->pluck('parent_id');
        if ($parentIds->isNotEmpty()) {
            DB::table('categorias')->whereIn('id', $parentIds)->update(['is_sintetica' => true]);
        }

        Schema::table('categorias', function (Blueprint $table) {
            $table->dropColumn('tipo');
            $table->dropColumn('grupo');
        });
    }

    public function down(): void
    {
        Schema::table('categorias', function (Blueprint $table) {
            $table->string('tipo')->nullable();
            $table->string('grupo')->nullable();
        });

        // Restore tipo from FK
        $tipos = TipoCategoria::all()->keyBy('id');
        DB::table('categorias')->chunkById(100, function ($categorias) use ($tipos) {
            foreach ($categorias as $cat) {
                $tipo = $tipos->get($cat->tipo_categoria_id);
                if ($tipo) {
                    DB::table('categorias')->where('id', $cat->id)->update(['tipo' => $tipo->slug]);
                }
            }
        });

        Schema::table('categorias', function (Blueprint $table) {
            $table->dropForeign(['tipo_categoria_id']);
            $table->dropColumn('tipo_categoria_id');
            $table->dropColumn('is_sintetica');
        });
    }
};
