<?php

namespace App\Modules\Replenishment\Http\Controllers;

use App\Core\Orders\Http\OrderListQuery;
use App\Core\Orders\OrderDrafts;
use App\Modules\Replenishment\Http\Requests\OrderNotesRequest;
use App\Modules\Replenishment\Http\Resources\ReplenishmentOrderCollection;
use App\Modules\Replenishment\Http\Resources\ReplenishmentOrderResource;
use App\Modules\Replenishment\Http\Support\OrderAccess;
use App\Modules\Replenishment\Models\ReplenishmentOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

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
     * GET /api/v1/replenishment-orders: filtri e ordinamenti comuni (OrderListQuery).
     */
    public function index(Request $request): ReplenishmentOrderCollection
    {
        return new ReplenishmentOrderCollection(OrderListQuery::paginate(OrderAccess::visibleTo($request->user()), $request));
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
    public function store(OrderNotesRequest $request, OrderDrafts $drafts): JsonResponse
    {
        $order = $drafts->create(
            ReplenishmentOrder::class,
            (int) $request->user()?->getAuthIdentifier(),
            ['notes' => $request->notes()],
        );

        return self::detail($order)->response()->setStatusCode(201);
    }

    /**
     * PUT /api/v1/replenishment-orders/{order}: note della bozza.
     */
    public function update(OrderNotesRequest $request, ReplenishmentOrder $order): ReplenishmentOrderResource
    {
        OrderDrafts::assertEditable($order, $request->user());
        $order->update(['notes' => $request->notes()]);

        return self::detail($order);
    }

    /**
     * DELETE /api/v1/replenishment-orders/{order}: eliminazione della bozza (204).
     */
    public function destroy(Request $request, ReplenishmentOrder $order): Response
    {
        OrderDrafts::assertEditable($order, $request->user());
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
