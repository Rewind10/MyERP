<?php

namespace App\Modules\Fulfillment\Http\Controllers;

use App\Core\Orders\Http\OrderLines;
use App\Modules\Fulfillment\Http\Requests\PickingLineRequest;
use App\Modules\Fulfillment\Http\Resources\PickingOrderResource;
use App\Modules\Fulfillment\Models\PickingOrder;
use App\Modules\Fulfillment\Models\PickingOrderLine;
use Illuminate\Http\Request;

/**
 * Righe della bozza di prelievo: aggiunta, modifica della quantità, rimozione (regole comuni
 * in OrderLines). Ogni risposta è il dettaglio aggiornato dell'ordine.
 */
class PickingLineController
{
    /**
     * POST /api/v1/picking-orders/{picking}/lines
     */
    public function store(PickingLineRequest $request, PickingOrder $picking): PickingOrderResource
    {
        OrderLines::add($picking, $request->user(), $request->integer('article_id'), $request->validated('quantity'));

        return PickingOrderController::detail($picking);
    }

    /**
     * PUT /api/v1/picking-orders/{picking}/lines/{line}
     */
    public function update(PickingLineRequest $request, PickingOrder $picking, PickingOrderLine $line): PickingOrderResource
    {
        OrderLines::update($picking, $line, $request->user(), $request->validated('quantity'));

        return PickingOrderController::detail($picking);
    }

    /**
     * DELETE /api/v1/picking-orders/{picking}/lines/{line}
     */
    public function destroy(Request $request, PickingOrder $picking, PickingOrderLine $line): PickingOrderResource
    {
        OrderLines::remove($picking, $line, $request->user());

        return PickingOrderController::detail($picking);
    }
}
