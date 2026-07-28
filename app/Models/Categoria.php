<?php

namespace App\Models;

use App\Enums\TipoTransacao;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Categoria extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'parent_id', 'nome', 'tipo_categoria_id', 'icone', 'cor', 'protegida', 'ordem', 'is_sintetica'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Categoria::class, 'parent_id');
    }

    public function transacoes(): HasMany
    {
        return $this->hasMany(Transacao::class);
    }

    public function tipoCategoria(): BelongsTo
    {
        return $this->belongsTo(TipoCategoria::class, 'tipo_categoria_id');
    }

    public function isSintetica(): bool
    {
        return $this->is_sintetica || $this->isAgregadora();
    }

    public function isAnalitica(): bool
    {
        return ! $this->isSintetica();
    }

    public function isAgregadora(): bool
    {
        if ($this->relationLoaded('children')) {
            return $this->children->isNotEmpty();
        }

        return $this->children()->exists();
    }

    public function totalAgregado(?int $mes = null, ?int $ano = null, ?int $userId = null): float
    {
        $descendantIds = $this->getDescendantIds();
        $descendantIds[] = $this->id;

        $query = Transacao::whereIn('categoria_id', $descendantIds)
            ->where('tipo', TipoTransacao::Despesa);

        if ($mes) {
            $query->whereMonth('data', $mes);
        }
        if ($ano) {
            $query->whereYear('data', $ano);
        }
        if ($userId) {
            $query->where('user_id', $userId);
        }

        return (float) $query->sum('valor');
    }

    public function getDescendantIds(): array
    {
        $ids = [];
        $children = $this->relationLoaded('children')
            ? $this->children
            : $this->children()->get();

        foreach ($children as $child) {
            $ids[] = $child->id;
            $ids = array_merge($ids, $child->getDescendantIds());
        }

        return $ids;
    }

    public function scopeFolhas(Builder $query): Builder
    {
        return $query->whereDoesntHave('children');
    }

    public function scopeAgregadoras(Builder $query): Builder
    {
        return $query->whereHas('children');
    }

    public function scopeRaizes(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    public function scopeOrdenadas(Builder $query): Builder
    {
        return $query->orderBy('ordem')->orderBy('nome');
    }

    public function scopeTreeOrdered(Builder $query): Builder
    {
        $table = $query->getModel()->getTable();
        $driver = $query->getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            $lpad = "SUBSTR('0000000000' || CAST(COALESCE(c.ordem, 0) AS TEXT), -10, 10)";
            $sortPath = $lpad;
        } else {
            $lpad = "LPAD(COALESCE(c.ordem, 0), 10, '0')";
            $sortPath = "CAST({$lpad} AS CHAR(200))";
        }

        $ids = DB::select("
            WITH RECURSIVE tree AS (
                SELECT c.id, c.parent_id,
                       COALESCE(tc.ordem, 99) AS tipo_sort,
                       {$sortPath} AS sort_path
                FROM {$table} c
                LEFT JOIN tipos_categoria tc ON c.tipo_categoria_id = tc.id
                WHERE c.parent_id IS NULL
                UNION ALL
                SELECT c.id, c.parent_id,
                       t.tipo_sort,
                       CONCAT(t.sort_path, '/', {$lpad})
                FROM {$table} c
                INNER JOIN tree t ON c.parent_id = t.id
            )
            SELECT id FROM tree ORDER BY tipo_sort, sort_path
        ");

        $ids = array_column($ids, 'id');

        if (empty($ids)) {
            return $query;
        }

        $caseSql = 'CASE id';
        foreach ($ids as $index => $id) {
            $caseSql .= " WHEN {$id} THEN {$index}";
        }
        $caseSql .= ' END';

        return $query->orderByRaw($caseSql);
    }

    protected static function booted(): void
    {
        static::saving(function (self $categoria) {
            if ($categoria->children()->exists()) {
                $categoria->is_sintetica = true;
            }
        });

        static::updating(function (self $categoria) {
            if ($categoria->isDirty('nome') && $categoria->getOriginal('protegida')) {
                return false;
            }
        });

        static::deleting(function (self $categoria) {
            if ($categoria->protegida) {
                return false;
            }
        });
    }

    public function getNomeComNivelAttribute(): string
    {
        $nivel = 0;
        $cat = $this;
        while ($cat->parent) {
            $nivel++;
            $cat = $cat->parent;
        }

        return str_repeat('— ', $nivel).$this->nome;
    }
}
