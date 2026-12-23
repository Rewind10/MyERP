<?php

namespace App\Modules\Fulfillment\Http\Controllers;

use App\Core\Orders\Http\OrderListQuery;
use App\Core\Orders\OrderDrafts;
use App\Modules\Customers\Contracts\CustomerDirectory;
use App\Modules\Fulfillment\Http\Requests\PickingOrderRequest;
use App\Modules\Fulfillment\Http\Resources\PickingOrderCollection;
use App\Modules\Fulfillment\Http\Resources\PickingOrderResource;
use App\Modules\Fulfillment\Http\Support\PickingAccess;
use App\Modules\Fulfillment\Models\PickingOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Spatie\QueryBuilder\AllowedFilter;

/**
 * Ordini di prelievo: elenco, dettaglio e gestione della bozza
 * (permesso view-picking sulle rotte; visibilità per ruolo in PickingAccess).
 *
 * L'ordine nell'URL ({picking}) è già ristretto a quelli visibili all'utente: un ordine
 * altrui risponde 404 (binding in FulfillmentServiceProvider).
 */
class PickingOrderController
{
    /**
     * GET /api/v1/picking-orders: filtri e ordinamenti comuni (OrderListQuery) più
     * filter[customer_id].
     */
    public function index(Request $request): PickingOrderCollection
    {
        return new PickingOrderCollection(OrderListQuery::paginate(
            PickingAccess::visibleTo($request->user()),
            $request,
            [AllowedFilter::exact('customer_id')],
        ));
    }

    /**
     * GET /api/v1/picking-orders/{picking}: dettaglio con righe, disponibile e storico.
     */
    public function show(PickingOrder $picking): PickingOrderResource
    {
        return self::detail($picking);
    }

    /**
     * POST /api/v1/picking-orders: nuova bozza dell'agent per un suo cliente (201).
     * 409 draft_already_exists con l'id della bozza esistente.
     */
    public function store(PickingOrderRequest $request, OrderDrafts $drafts): JsonResponse
    {
        $order = $drafts->create(
            PickingOrder::class,
            (int) $request->user()?->getAuthIdentifier(),
            [...self::customer($request), 'notes' => $request->notes()],
        );

        return self::detail($order)->response()->setStatusCode(201);
    }

    /**
     * PUT /api/v1/picking-orders/{picking}: cliente e note della bozza.
     */
    public function update(PickingOrderRequest $request, PickingOrder $picking): PickingOrderResource
    {
        OrderDrafts::assertEditable($picking, $request->user());
        $picking->update([...self::customer($request), 'notes' => $request->notes()]);

        return self::detail($picking);
    }

    /**
     * DELETE /api/v1/picking-orders/{picking}: eliminazione della bozza (204).
     */
    public function destroy(Request $request, PickingOrder $picking): Response
    {
        OrderDrafts::assertEditable($picking, $request->user());
        $picking->delete();

        return response()->noContent();
    }

    /**
     * Risorsa di dettaglio, con righe e storico ricaricati.
     */
    public static function detail(PickingOrder $order): PickingOrderResource
    {
        return (new PickingOrderResource($order->load('lines', 'statusChanges')))->withDetail();
    }

    /**
     * Cliente scelto (già validato) con l'indirizzo di spedizione da copiare nell'ordine.
     *
     * @return array<string, mixed>
     */
    private static function customer(PickingOrderRequest $request): array
    {
        $customerId = $request->integer('customer_id');

        return PickingOrder::customerAttributes(app(CustomerDirectory::class)->summariesByIds([$customerId])[$customerId]);
    }
}
