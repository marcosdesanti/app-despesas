<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $categorias = Categoria::with('parent', 'tipoCategoria')
            ->where(function ($q) {
                $q->whereNull('user_id')->orWhere('user_id', auth()->id());
            })
            ->orderBy('parent_id')
            ->orderBy('nome')
            ->get()
            ->map(fn ($cat) => [
                'id' => $cat->id,
                'parent_id' => $cat->parent_id,
                'nome' => $cat->nome,
                'tipo' => $cat->tipoCategoria?->slug,
                'icone' => $cat->icone,
                'protegida' => $cat->protegida,
                'ordem' => $cat->ordem,
                'is_sintetica' => $cat->isSintetica(),
                'is_analitica' => $cat->isAnalitica(),
                'nivel' => $cat->getNomeComNivelAttribute(),
            ]);

        return response()->json($categorias);
    }

    public function arvore(): JsonResponse
    {
        $categorias = Categoria::with('children', 'tipoCategoria')
            ->where(function ($q) {
                $q->whereNull('user_id')->orWhere('user_id', auth()->id());
            })
            ->get()
            ->keyBy('id');

        $arvore = $this->montarArvore(
            $categorias->whereNull('parent_id'),
            $categorias,
        );

        return response()->json($arvore);
    }

    public function mover(Request $request, Categoria $categoria): JsonResponse
    {
        $validated = $request->validate([
            'parent_id' => 'nullable|exists:categorias,id',
            'ordem' => 'required|integer|min:0',
        ]);

        if ($categoria->protegida && $validated['parent_id'] !== null) {
            return response()->json([
                'message' => 'Categorias protegidas não podem ser movidas para dentro de outra categoria.',
            ], 422);
        }

        if ($validated['parent_id'] && $categoria->getDescendantIds() && in_array($validated['parent_id'], $categoria->getDescendantIds())) {
            return response()->json([
                'message' => 'Não é possível mover uma categoria para dentro de uma de suas subcategorias.',
            ], 422);
        }

        Categoria::where('parent_id', $validated['parent_id'])
            ->where('ordem', '>=', $validated['ordem'])
            ->where('id', '!=', $categoria->id)
            ->increment('ordem');

        $categoria->update([
            'parent_id' => $validated['parent_id'],
            'ordem' => $validated['ordem'],
        ]);

        return response()->json($categoria->fresh());
    }

    private function montarArvore(Collection $raizes, Collection $categorias): array
    {
        $resultado = [];

        foreach ($raizes as $cat) {
            $resultado[] = [
                'id' => $cat->id,
                'nome' => $cat->nome,
                'tipo' => $cat->tipoCategoria?->slug,
                'icone' => $cat->icone,
                'protegida' => $cat->protegida,
                'ordem' => $cat->ordem,
                'is_sintetica' => $cat->isSintetica(),
                'is_analitica' => $cat->isAnalitica(),
                'children' => $this->montarArvore(
                    $categorias->where('parent_id', $cat->id),
                    $categorias,
                ),
            ];
        }

        return $resultado;
    }
}
