<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Core\Database\Like;
use App\Core\Http\PerPage;
use App\Modules\Catalog\Http\Requests\CategoryRequest;
use App\Modules\Catalog\Http\Resources\CategoryResource;
use App\Modules\Catalog\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * Categorie degli articoli (solo admin: permesso manage-catalog sulle rotte).
 *
 * Non si eliminano: si disattivano. Una categoria disattivata resta sugli articoli
 * che la usano ma non si può scegliere per i nuovi.
 */
class CategoryController
{
    /**
     * GET /api/v1/categories
     *
     * Filtri: filter[search] (nome), filter[is_active]. Ordinamenti: name, articles_count.
     * Ogni categoria riporta il numero di articoli.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $categories = QueryBuilder::for(Category::query()->withCount('articles'))
            ->allowedFilters(
                AllowedFilter::callback('search', fn (Builder $query, mixed $value) => $query
                    ->where('name', 'like', Like::contains($value))),
                AllowedFilter::exact('is_active'),
            )
            ->allowedSorts('name', 'articles_count')
            ->defaultSort('name')
            ->paginate(PerPage::from($request))
            ->withQueryString();

        return CategoryResource::collection($categories);
    }

    /**
     * POST /api/v1/categories
     */
    public function store(CategoryRequest $request): JsonResponse
    {
        $category = Category::query()->create([...$request->validated(), 'is_active' => true]);

        return (new CategoryResource($category->loadCount('articles')))->response()->setStatusCode(201);
    }

    /**
     * PUT /api/v1/categories/{category}
     */
    public function update(CategoryRequest $request, Category $category): CategoryResource
    {
        $category->update($request->validated());

        return new CategoryResource($category->loadCount('articles'));
    }

    /**
     * POST /api/v1/categories/{category}/activate
     */
    public function activate(Category $category): CategoryResource
    {
        $category->update(['is_active' => true]);

        return new CategoryResource($category->loadCount('articles'));
    }

    /**
     * POST /api/v1/categories/{category}/deactivate
     */
    public function deactivate(Category $category): CategoryResource
    {
        $category->update(['is_active' => false]);

        return new CategoryResource($category->loadCount('articles'));
    }
}
