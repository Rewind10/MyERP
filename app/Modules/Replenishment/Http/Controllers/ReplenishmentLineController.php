<?php

namespace App\Modules\Replenishment\Http\Controllers;

use App\Core\Orders\Http\OrderLines;
use App\Modules\Replenishment\Http\Requests\LineRequest;
use App\Modules\Replenishment\Http\Resources\ReplenishmentOrderResource;
use App\Modules\Replenishment\Models\ReplenishmentOrder;
use App\Modules\Replenishment\Models\ReplenishmentOrderLine;
use Illuminate\Http\Request;

/**
 * Righe della bozza: aggiunta, modifica della quantità, rimozione (regole comuni in
 * OrderLines). Ogni risposta è il dettaglio aggiornato dell'ordine, con i limiti ricalcolati.
 */
class ReplenishmentLineController
{
    /**
     * POST /api/v1/replenishment-orders/{order}/lines
     */
    public function store(LineRequest $request, ReplenishmentOrder $order): ReplenishmentOrderResource
    {
        OrderLines::add($order, $request->user(), $request->integer('article_id'), $request->validated('quantity'));

        return ReplenishmentOrderController::detail($order);
    }

    /**
     * PUT /api/v1/replenishment-orders/{order}/lines/{line}
     */
    public function update(LineRequest $request, ReplenishmentOrder $order, ReplenishmentOrderLine $line): ReplenishmentOrderResource
    {
        OrderLines::update($order, $line, $request->user(), $request->validated('quantity'));

        return ReplenishmentOrderController::detail($order);
    }

    /**
     * DELETE /api/v1/replenishment-orders/{order}/lines/{line}
     */
    public function destroy(Request $request, ReplenishmentOrder $order, ReplenishmentOrderLine $line): ReplenishmentOrderResource
    {
        OrderLines::remove($order, $line, $request->user());

        return ReplenishmentOrderController::detail($order);
    }
}
