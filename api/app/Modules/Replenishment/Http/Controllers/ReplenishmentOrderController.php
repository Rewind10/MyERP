<?php

namespace App\Modules\Replenishment\Http\Controllers;

use App\Core\Http\PerPage;
use App\Modules\Replenishment\Actions\CreateDraft;
use App\Modules\Replenishment\Http\Requests\OrderNotesRequest;
use App\Modules\Replenishment\Http\Resources\ReplenishmentOrderCollection;
use App\Modules\Replenishment\Http\Resources\ReplenishmentOrderResource;
use App\Modules\Replenishment\Http\Support\EditableDraft;
use App\Modules\Replenishment\Http\Support\OrderAccess;
use App\Modules\Replenishment\Models\ReplenishmentOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * Ordini di rifornimento: elenco, dettaglio e gestione della bozza
 * (permesso view-replenishment sulle rotte; visibilità per ruolo in OrderAccess).
 *
 * L'ordine nell'URL ({order}) è già ristretto a quelli visibili all'utente: un ordine
 * altrui risponde 404 (binding in ReplenishmentServiceProvider).
 */
class ReplenishmentOrderController
{
    /**
     * GET /api/v1/replenishment-orders
     *
     * Filtri: filter[status] (uno o più, separati da virgola), filter[agent_id],
     * filter[warehouse_id], filter[search] (numero), filter[date_from] e filter[date_to]
     * (data di invio, AAAA-MM-GG). Ordinamenti: number, submitted_at, updated_at
     * (predefinito: dal più recente).
     */
    public function index(Request $request): ReplenishmentOrderCollection
    {
        $orders = QueryBuilder::for(OrderAccess::visibleTo($request->user())->withCount('lines'))
            ->allowedFilters(
                AllowedFilter::exact('status'),
                AllowedFilter::exact('agent_id'),
                AllowedFilter::exact('warehouse_id'),
                AllowedFilter::partial('search', 'number'),
                AllowedFilter::callback('date_from', fn (Builder $query, mixed $value) => $query->whereDate('submitted_at', '>=', (string) $value)),
                AllowedFilter::callback('date_to', fn (Builder $query, mixed $value) => $query->whereDate('submitted_at', '<=', (string) $value)),
            )
            ->allowedSorts('number', 'submitted_at', 'updated_at')
            ->defaultSort('-updated_at')
            ->orderByDesc('id')
            ->paginate(PerPage::from($request))
            ->withQueryString();

        return new ReplenishmentOrderCollection($orders);
    }

    /**
     * GET /api/v1/replenishment-orders/{order}: dettaglio con righe, limiti e storico.
     */
    public function show(ReplenishmentOrder $order): ReplenishmentOrderResource
    {
        return self::detail($order);
    }

    /**
     * POST /api/v1/replenishment-orders: nuova bozza dell'agent (201).
     * 409 draft_already_exists con l'id della bozza esistente.
     */
    public function store(OrderNotesRequest $request, CreateDraft $createDraft): JsonResponse
    {
        $order = $createDraft->execute((int) $request->user()?->getAuthIdentifier(), $request->notes());

        return self::detail($order)->response()->setStatusCode(201);
    }

    /**
     * PUT /api/v1/replenishment-orders/{order}: note della bozza.
     */
    public function update(OrderNotesRequest $request, ReplenishmentOrder $order): ReplenishmentOrderResource
    {
        EditableDraft::assert($order, $request->user());
        $order->update(['notes' => $request->notes()]);

        return self::detail($order);
    }

    /**
     * DELETE /api/v1/replenishment-orders/{order}: eliminazione della bozza (204).
     */
    public function destroy(Request $request, ReplenishmentOrder $order): Response
    {
        EditableDraft::assert($order, $request->user());
        $order->delete();

        return response()->noContent();
    }

    /**
     * Risorsa di dettaglio, con righe e storico ricaricati.
     */
    public static function detail(ReplenishmentOrder $order): ReplenishmentOrderResource
    {
        return (new ReplenishmentOrderResource($order->load('lines', 'statusChanges')))->withDetail();
    }
}
