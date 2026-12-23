<?php

namespace App\Core\Orders\Http;

use App\Core\Http\PerPage;
use App\Core\Orders\Models\OrderDocument;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * Elenco paginato degli ordini (di ogni tipo) a partire dalla query già ristretta agli
 * ordini visibili all'utente, con filtri e ordinamenti comuni:
 *
 * - filter[status] (uno o più, separati da virgola), filter[agent_id], filter[warehouse_id],
 *   filter[search] (numero), filter[date_from] e filter[date_to] (data di invio, AAAA-MM-GG),
 *   più i filtri propri del tipo di ordine;
 * - ordinamenti: number, submitted_at, updated_at (predefinito: dal più recente).
 */
final class OrderListQuery
{
    /**
     * @template TOrder of OrderDocument
     *
     * @param  Builder<TOrder>  $visible
     * @param  list<AllowedFilter>  $extraFilters
     * @return LengthAwarePaginator<int, TOrder>
     */
    public static function paginate(Builder $visible, Request $request, array $extraFilters = []): LengthAwarePaginator
    {
        return QueryBuilder::for($visible->withCount('lines'))
            ->allowedFilters(
                AllowedFilter::exact('status'),
                AllowedFilter::exact('agent_id'),
                AllowedFilter::exact('warehouse_id'),
                AllowedFilter::partial('search', 'number'),
                AllowedFilter::callback('date_from', fn (Builder $query, mixed $value) => $query->whereDate('submitted_at', '>=', (string) $value)),
                AllowedFilter::callback('date_to', fn (Builder $query, mixed $value) => $query->whereDate('submitted_at', '<=', (string) $value)),
                ...$extraFilters,
            )
            ->allowedSorts('number', 'submitted_at', 'updated_at')
            ->defaultSort('-updated_at')
            ->orderByDesc('id')
            ->paginate(PerPage::from($request))
            ->withQueryString();
    }
}
