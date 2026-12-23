<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Core\Http\PerPage;
use App\Modules\Catalog\Contracts\ArticleDirectory;
use App\Modules\Inventory\Http\Resources\StockLevelCollection;
use App\Modules\Inventory\Http\Support\StockQuery;
use App\Modules\Inventory\Models\StockLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\AllowedSort;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * Giacenze della sede e degli agent negli hub (permesso view-stock sulle rotte).
 *
 * L'admin vede tutto, l'agent le proprie giacenze, l'operator quelle del suo hub
 * suddivise per agent (StockQuery::visibleTo). Le giacenze si modificano solo con
 * le rettifiche (StockAdjustmentController) e, dai passi 5 e 6, con gli ordini.
 */
class StockLevelController
{
    /**
     * GET /api/v1/stock-levels
     *
     * Filtri: filter[location] (headquarters | hubs), filter[warehouse_id], filter[agent_id],
     * filter[article_id], filter[search] (articolo), filter[out_of_stock] (disponibile a zero).
     * Ordinamenti: article (codice dell'articolo), on_hand, reserved, available, updated_at.
     */
    public function index(Request $request, ArticleDirectory $articles): StockLevelCollection
    {
        // Ordinamento per codice dell'articolo con la sottoquery del modulo Catalog;
        // va passato come oggetto anche a defaultSort (non è una colonna di stock_levels).
        $byArticle = AllowedSort::callback('article', fn (Builder $query, bool $descending) => $query
            ->orderBy($articles->skuQuery('stock_levels.article_id'), $descending ? 'desc' : 'asc')
            ->orderBy('id'));

        $levels = QueryBuilder::for(StockQuery::visibleTo(StockLevel::query()->with('warehouse'), $request))
            ->allowedFilters(
                ...StockQuery::filters(),
                ...[AllowedFilter::callback('out_of_stock', function (Builder $query, mixed $value) {
                    if (filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
                        $query->where('available', '<=', 0);
                    }
                })],
            )
            ->allowedSorts($byArticle, 'on_hand', 'reserved', 'available', 'updated_at')
            ->defaultSort($byArticle)
            ->paginate(PerPage::from($request))
            ->withQueryString();

        return new StockLevelCollection($levels);
    }
}
