<?php

namespace App\Modules\Inventory\Http\Support;

use App\Modules\Catalog\Contracts\ArticleDirectory;
use App\Modules\Identity\Contracts\UserDirectory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Spatie\QueryBuilder\AllowedFilter;

/**
 * Regole comuni agli elenchi di giacenze e movimenti, che hanno le stesse colonne
 * di ubicazione (article_id, warehouse_id, agent_id): visibilità per ruolo e filtri.
 */
final class StockQuery
{
    /**
     * Restringe la query a ciò che l'utente può vedere:
     * - admin (view-all-stock): tutto, sede compresa;
     * - agent (view-own-stock): solo le proprie giacenze negli hub;
     * - operator: le giacenze del proprio hub, di tutti gli agent.
     *
     * I filtri della richiesta si sommano a queste condizioni e non possono allargarle.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function visibleTo(Builder $query, Request $request): Builder
    {
        $userId = (int) $request->user()?->getAuthIdentifier();

        if (Gate::allows('view-all-stock')) {
            return $query;
        }

        if (Gate::allows('view-own-stock')) {
            return $query->where('agent_id', $userId);
        }

        // Operator senza hub assegnato: nessuna riga (warehouse_id 0 non esiste).
        return $query->where('warehouse_id', app(UserDirectory::class)->warehouseOf($userId) ?? 0);
    }

    /**
     * Filtri comuni: filter[location] (headquarters | hubs), filter[warehouse_id],
     * filter[agent_id], filter[article_id], filter[search] (codice, nome o codice a barre
     * dell'articolo, tramite il contratto ArticleDirectory).
     *
     * @return list<AllowedFilter>
     */
    public static function filters(): array
    {
        return [
            AllowedFilter::callback('location', function (Builder $query, mixed $value) {
                match ($value) {
                    'headquarters' => $query->whereNull('warehouse_id'),
                    'hubs' => $query->whereNotNull('warehouse_id'),
                    default => null,
                };
            }),
            AllowedFilter::exact('warehouse_id'),
            AllowedFilter::exact('agent_id'),
            AllowedFilter::exact('article_id'),
            AllowedFilter::callback('search', function (Builder $query, mixed $value) {
                $query->whereIn('article_id', app(ArticleDirectory::class)->searchQuery((string) $value));
            }),
        ];
    }
}
