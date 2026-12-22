<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Core\Database\Like;
use App\Core\Http\PerPage;
use App\Modules\Catalog\Http\Requests\ArticleRequest;
use App\Modules\Catalog\Http\Resources\ArticleCollection;
use App\Modules\Catalog\Http\Resources\ArticleResource;
use App\Modules\Catalog\Models\Article;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * Articoli del catalogo (solo admin: permesso manage-catalog sulle rotte).
 *
 * Non si eliminano: si disattivano. Un articolo disattivato resta nelle assegnazioni
 * ma non sarà ordinabile e non si può assegnare a nuovi agent.
 */
class ArticleController
{
    /**
     * GET /api/v1/articles
     *
     * Filtri: filter[search] (codice, nome, codice a barre), filter[category_id],
     * filter[unit_id], filter[is_active].
     * Ordinamenti: sku, name, assignments_count, created_at.
     * Ogni articolo riporta il numero di agent a cui è assegnato e la giacenza della sede.
     */
    public function index(Request $request): ArticleCollection
    {
        $articles = QueryBuilder::for(Article::query()->withCount('assignments'))
            ->allowedFilters(
                AllowedFilter::callback('search', function (Builder $query, mixed $value) {
                    $term = Like::contains($value);
                    $query->where(fn (Builder $q) => $q
                        ->where('sku', 'like', $term)
                        ->orWhere('name', 'like', $term)
                        ->orWhere('barcode', 'like', $term));
                }),
                AllowedFilter::exact('category_id'),
                AllowedFilter::exact('unit_id'),
                AllowedFilter::exact('is_active'),
            )
            ->allowedSorts('sku', 'name', 'assignments_count', 'created_at')
            ->defaultSort('sku')
            ->paginate(PerPage::from($request))
            ->withQueryString();

        return new ArticleCollection($articles);
    }

    /**
     * GET /api/v1/articles/{article}
     */
    public function show(Article $article): ArticleResource
    {
        return new ArticleResource($article->loadCount('assignments'));
    }

    /**
     * POST /api/v1/articles
     */
    public function store(ArticleRequest $request): JsonResponse
    {
        $article = Article::query()->create([...$request->validated(), 'is_active' => true]);

        return (new ArticleResource($article->load('category', 'unit')->loadCount('assignments')))->response()->setStatusCode(201);
    }

    /**
     * PUT /api/v1/articles/{article}
     *
     * Categoria e unità di misura vengono ricaricate: potrebbero essere cambiate.
     */
    public function update(ArticleRequest $request, Article $article): ArticleResource
    {
        $article->update($request->validated());

        return new ArticleResource($article->load('category', 'unit')->loadCount('assignments'));
    }

    /**
     * POST /api/v1/articles/{article}/activate
     */
    public function activate(Article $article): ArticleResource
    {
        $article->update(['is_active' => true]);

        return new ArticleResource($article->loadCount('assignments'));
    }

    /**
     * POST /api/v1/articles/{article}/deactivate
     */
    public function deactivate(Article $article): ArticleResource
    {
        $article->update(['is_active' => false]);

        return new ArticleResource($article->loadCount('assignments'));
    }
}
