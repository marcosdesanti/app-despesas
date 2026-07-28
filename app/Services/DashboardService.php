<?php

namespace App\Services;

use App\DTOs\DashboardDTO;
use App\Models\Categoria;
use App\Models\User;
use Illuminate\Support\Collection;

class DashboardService
{
    public function __construct(
        private SaldoDisponivelService $saldoService,
        private LimitePessoalService $limiteService,
        private FaturaService $faturaService,
        private ProjecaoService $projecaoService,
        private AlertaService $alertaService,
    ) {}

    public function obterDados(User $user): DashboardDTO
    {
        $saldo = $this->saldoService->calcular($user);
        $limite = $this->limiteService->calcular($user);
        $faturaAtual = $this->faturaService->obterFaturaAtual($user);
        $faturaFutura = $this->faturaService->obterFaturaFutura($user);
        $projecao = $this->projecaoService->projetar($user, 3);
        $alertas = $this->alertaService->verificar($user);

        $gastosPorCategoria = $this->calcularGastosHierarquicos($user, (int) now()->month, (int) now()->year);

        $disponivelFinal = (float) $saldo->saldoDisponivelReal;
        if ($limite->limiteGlobal !== null) {
            $disponivelFinal = min(
                (float) $saldo->saldoDisponivelReal,
                (float) $limite->saldoRestante
            );
        }

        return new DashboardDTO(
            saldoDisponivel: $saldo->toArray(),
            limitePessoal: $limite->toArray(),
            faturas: [
                'atual' => $faturaAtual,
                'futura' => $faturaFutura,
            ],
            gastosPorCategoria: $gastosPorCategoria,
            projecao: $projecao,
            alertas: $alertas,
            disponivelFinal: number_format($disponivelFinal, 2, '.', ''),
        );
    }

    private function calcularGastosHierarquicos(User $user, int $mes, int $ano): array
    {
        $transacoesPorCat = $user->transacoes()
            ->selectRaw('categoria_id, SUM(valor) as total')
            ->where('tipo', 'despesa')
            ->whereMonth('data', $mes)
            ->whereYear('data', $ano)
            ->groupBy('categoria_id')
            ->pluck('total', 'categoria_id')
            ->map(fn ($v) => (float) $v);

        $categorias = Categoria::with('children')
            ->where(function ($q) use ($user) {
                $q->whereNull('user_id')->orWhere('user_id', $user->id);
            })
            ->get()
            ->keyBy('id');

        $totais = [];
        foreach ($categorias as $cat) {
            $totais[$cat->id] = $this->somarSubarvore($cat, $categorias, $transacoesPorCat);
        }

        $arvore = $this->montarArvore(
            $categorias->whereNull('parent_id'),
            $categorias,
            $transacoesPorCat,
            $totais,
        );

        $arvore = $this->ordenarElimitar($arvore);

        return $arvore;
    }

    private function somarSubarvore(Categoria $categoria, Collection $categorias, Collection $transacoes): float
    {
        $total = (float) ($transacoes[$categoria->id] ?? 0);

        foreach ($categorias->where('parent_id', $categoria->id) as $child) {
            $total += $this->somarSubarvore($child, $categorias, $transacoes);
        }

        return $total;
    }

    private function montarArvore(Collection $raizes, Collection $categorias, Collection $transacoes, array $totais): array
    {
        $resultado = [];

        foreach ($raizes as $cat) {
            $total = $totais[$cat->id] ?? 0;
            $item = [
                'categoria' => $cat->nome,
                'categoria_id' => $cat->id,
                'total' => $total,
                'is_sintetica' => $cat->isSintetica(),
                'is_analitica' => $cat->isAnalitica(),
                'grupo' => $cat->grupo,
                'children' => $this->montarArvore(
                    $categorias->where('parent_id', $cat->id),
                    $categorias,
                    $transacoes,
                    $totais,
                ),
            ];
            if ($total > 0 || $cat->isSintetica()) {
                $resultado[] = $item;
            }
        }

        return $resultado;
    }

    private function ordenarElimitar(array $arvore): array
    {
        $flat = [];
        $this->achatarRecursivo($arvore, $flat);

        usort($flat, fn ($a, $b) => $b['total'] <=> $a['total']);

        $top5 = array_slice($flat, 0, 5);

        return $this->reconstruirTop5($top5, $arvore);
    }

    private function achatarRecursivo(array $nodes, array &$flat): void
    {
        foreach ($nodes as $node) {
            $flat[] = $node;
            if (! empty($node['children'])) {
                $this->achatarRecursivo($node['children'], $flat);
            }
        }
    }

    private function reconstruirTop5(array $top5, array $arvore): array
    {
        $topIds = collect($top5)->pluck('categoria_id')->toArray();

        return $this->filtrarArvore($arvore, $topIds);
    }

    private function filtrarArvore(array $nodes, array $keepIds): array
    {
        $result = [];
        foreach ($nodes as $node) {
            $children = ! empty($node['children'])
                ? $this->filtrarArvore($node['children'], $keepIds)
                : [];

            if (in_array($node['categoria_id'], $keepIds) || ! empty($children)) {
                $node['children'] = $children;
                $result[] = $node;
            }
        }

        return $result;
    }
}
