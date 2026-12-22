<?php

namespace App\Modules\Catalog\Services;

use App\Core\Database\Like;
use App\Modules\Catalog\Contracts\ArticleDirectory;
use App\Modules\Catalog\Data\ArticleSummary;
use App\Modules\Catalog\Models\Article;
use App\Modules\Catalog\Models\ArticleAssignment;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;

/**
 * Implementazione del contratto ArticleDirectory sui modelli del modulo Catalog.
 */
class EloquentArticleDirectory implements ArticleDirectory
{
    /**
     * {@inheritDoc}
     */
    public function summariesByIds(array $articleIds): array
    {
        if ($articleIds === []) {
            return [];
        }

        return Article::query()
            ->whereKey(array_values(array_unique($articleIds)))
            ->get()
            ->mapWithKeys(fn (Article $article) => [$article->id => self::summary($article)])
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    public function find(int $articleId): ?ArticleSummary
    {
        $article = Article::query()->find($articleId);

        return $article !== null ? self::summary($article) : null;
    }

    /**
     * {@inheritDoc}
     */
    public function activeIds(): array
    {
        /** @var list<int> $ids */
        $ids = Article::query()->where('is_active', true)->orderBy('sku')->pluck('id')->all();

        return $ids;
    }

    /**
     * {@inheritDoc}
     */
    public function assignedTo(int $agentId): array
    {
        /** @var array<int, string> $assigned */
        $assigned = ArticleAssignment::query()
            ->where('agent_id', $agentId)
            ->pluck('max_stock', 'article_id')
            ->all();

        return $assigned;
    }

    /**
     * {@inheritDoc}
     */
    public function searchQuery(string $term): Builder
    {
        $like = Like::contains($term);

        return Article::query()
            ->select('id')
            ->where(fn (EloquentBuilder $q) => $q
                ->where('sku', 'like', $like)
                ->orWhere('name', 'like', $like)
                ->orWhere('barcode', 'like', $like))
            ->toBase();
    }

    /**
     * {@inheritDoc}
     */
    public function skuQuery(string $articleColumn): Builder
    {
        return Article::query()->select('sku')->whereColumn('articles.id', $articleColumn)->toBase();
    }

    /**
     * Dati essenziali di un articolo (unità di misura già caricata dal modello).
     */
    private static function summary(Article $article): ArticleSummary
    {
        return new ArticleSummary(
            id: $article->id,
            sku: $article->sku,
            name: $article->name,
            isActive: $article->is_active,
            unitCode: $article->unit->code,
            decimals: $article->unit->decimals,
        );
    }
}
