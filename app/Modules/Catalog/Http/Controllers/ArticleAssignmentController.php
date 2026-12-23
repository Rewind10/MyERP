<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Core\Database\Like;
use App\Core\Http\PerPage;
use App\Modules\Catalog\Http\Requests\ArticleAssignmentRequest;
use App\Modules\Catalog\Http\Resources\ArticleAssignmentCollection;
use App\Modules\Catalog\Http\Resources\ArticleAssignmentResource;
use App\Modules\Catalog\Models\Article;
use App\Modules\Catalog\Models\ArticleAssignment;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Inventory\Contracts\StockDirectory;
use App\Modules\Inventory\Contracts\WarehouseDirectory;
use App\Modules\Replenishment\Contracts\ReplenishmentDirectory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\AllowedSort;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * Assegnazione degli articoli agli agent, con la giacenza massima
 * (solo admin: permesso manage-catalog sulle rotte).
 *
 * Una sola risorsa serve sia il dettaglio dell'articolo (filter[article_id]) sia
 * quello dell'agent (filter[agent_id]). Rimuovere un'assegnazione elimina la riga:
 * l'articolo non è più ordinabile dall'agent, ma la giacenza residua (tabelle di stock)
 * resta prelevabile.
 */
class ArticleAssignmentController
{
    /**
     * GET /api/v1/article-assignments
     *
     * Filtri: filter[article_id], filter[agent_id], filter[search] (codice e nome dell'articolo),
     * filter[out_of_stock] (disponibile dell'agent a zero o nessuna giacenza).
     * Ordinamenti: article (codice dell'articolo), max_stock, available (disponibile
     * dell'agent), updated_at. Ogni assegnazione riporta la giacenza dell'agent.
     */
    public function index(Request $request): ArticleAssignmentCollection
    {
        return new ArticleAssignmentCollection(self::listQuery(ArticleAssignment::query(), $request));
    }

    /**
     * POST /api/v1/article-assignments
     */
    public function store(ArticleAssignmentRequest $request): JsonResponse
    {
        $assignment = ArticleAssignment::query()->create([
            ...$request->validated(),
            'assigned_by' => $request->user()?->getAuthIdentifier(),
        ]);

        return self::resource($assignment)->response()->setStatusCode(201);
    }

    /**
     * PUT /api/v1/article-assignments/{assignment}: modifica della giacenza massima.
     */
    public function update(ArticleAssignmentRequest $request, ArticleAssignment $assignment): ArticleAssignmentResource
    {
        $assignment->update([
            'max_stock' => $request->validated('max_stock'),
            'assigned_by' => $request->user()?->getAuthIdentifier(),
        ]);

        return self::resource($assignment);
    }

    /**
     * DELETE /api/v1/article-assignments/{assignment}
     */
    public function destroy(ArticleAssignment $assignment): Response
    {
        $assignment->delete();

        return response()->noContent();
    }

    /**
     * Elenco paginato di assegnazioni con filtri e ordinamenti comuni, usato anche
     * dagli articoli dell'agent (MyArticleController) a partire da una query già ristretta.
     *
     * L'articolo è caricato con categoria e unità ($with del modello): una query per pagina.
     *
     * @param  Builder<ArticleAssignment>  $base
     * @return LengthAwarePaginator<int, ArticleAssignment>
     */
    public static function listQuery(Builder $base, Request $request): LengthAwarePaginator
    {
        // Ordinamento per codice dell'articolo, con una sottoquery (niente join).
        // Va passato come oggetto anche a defaultSort: con il solo nome la libreria
        // lo tratterebbe come una colonna di article_assignments, che non esiste.
        $byArticle = AllowedSort::callback('article', fn (Builder $query, bool $descending) => $query
            ->orderBy(
                Article::query()->select('sku')->whereColumn('articles.id', 'article_assignments.article_id'),
                $descending ? 'desc' : 'asc',
            ));

        // Disponibile dell'agent per l'articolo, letto con la sottoquery del modulo Inventory
        // (NULL se l'agent non ha ancora giacenza: vale zero).
        $available = app(StockDirectory::class)->agentAvailableQuery('article_assignments.agent_id', 'article_assignments.article_id');
        $byAvailable = AllowedSort::callback('available', fn (Builder $query, bool $descending) => $query
            ->orderByRaw('coalesce(('.$available->toSql().'), 0) '.($descending ? 'desc' : 'asc'), $available->getBindings()));

        return QueryBuilder::for($base->with('article'))
            ->allowedFilters(
                AllowedFilter::exact('article_id'),
                AllowedFilter::exact('agent_id'),
                AllowedFilter::callback('search', function (Builder $query, mixed $value) {
                    $term = Like::contains($value);
                    $query->whereHas('article', fn (Builder $a) => $a
                        ->where(fn (Builder $q) => $q->where('sku', 'like', $term)->orWhere('name', 'like', $term)));
                }),
                AllowedFilter::callback('out_of_stock', function (Builder $query, mixed $value) use ($available) {
                    if (filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
                        $query->whereRaw('coalesce(('.$available->toSql().'), 0) <= 0', $available->getBindings());
                    }
                }),
            )
            ->allowedSorts($byArticle, 'max_stock', $byAvailable, 'updated_at')
            ->defaultSort($byArticle)
            ->paginate(PerPage::from($request))
            ->withQueryString();
    }

    /**
     * Risorsa di una singola assegnazione, con agent, magazzino, giacenza e merce in arrivo
     * letti tramite i contratti.
     */
    private static function resource(ArticleAssignment $assignment): ArticleAssignmentResource
    {
        $assignment->load('article');
        $agent = app(UserDirectory::class)->agentsByIds([$assignment->agent_id])[$assignment->agent_id] ?? null;
        $warehouseName = $agent?->warehouseId !== null
            ? (app(WarehouseDirectory::class)->namesByIds([$agent->warehouseId])[$agent->warehouseId] ?? null)
            : null;

        $key = "{$assignment->agent_id}:{$assignment->article_id}";
        $stock = app(StockDirectory::class)->agentLevels([$assignment->agent_id], [$assignment->article_id]);
        $incoming = app(ReplenishmentDirectory::class)->incomingQuantities([$assignment->agent_id], [$assignment->article_id]);

        return (new ArticleAssignmentResource($assignment))
            ->withAgent($agent, $warehouseName)
            ->withStock($stock[$key] ?? null)
            ->withIncoming($incoming[$key] ?? null);
    }
}
