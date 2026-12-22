<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Core\Http\PerPage;
use App\Modules\Inventory\Http\Resources\StockMovementCollection;
use App\Modules\Inventory\Http\Support\StockQuery;
use App\Modules\Inventory\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * Registro dei movimenti di magazzino, in sola lettura (permesso view-stock sulle rotte),
 * con la stessa visibilità per ruolo delle giacenze.
 */
class StockMovementController
{
    /**
     * GET /api/v1/stock-movements
     *
     * Filtri: quelli comuni delle giacenze (location, warehouse_id, agent_id, article_id,
     * search) più filter[type], filter[reason], filter[date_from] e filter[date_to]
     * (date AAAA-MM-GG, estremi compresi).
     * Ordinamenti: created_at (predefinito: dal più recente).
     */
    public function index(Request $request): StockMovementCollection
    {
        $movements = QueryBuilder::for(StockQuery::visibleTo(StockMovement::query()->with('warehouse'), $request))
            ->allowedFilters(
                ...StockQuery::filters(),
                ...[
                    AllowedFilter::exact('type'),
                    AllowedFilter::exact('reason'),
                    AllowedFilter::callback('date_from', fn (Builder $query, mixed $value) => $query->whereDate('created_at', '>=', (string) $value)),
                    AllowedFilter::callback('date_to', fn (Builder $query, mixed $value) => $query->whereDate('created_at', '<=', (string) $value)),
                ],
            )
            ->allowedSorts('created_at')
            ->defaultSort('-created_at')
            // A parità di data, il movimento registrato per ultimo viene prima.
            ->orderByDesc('id')
            ->paginate(PerPage::from($request))
            ->withQueryString();

        return new StockMovementCollection($movements);
    }
}
