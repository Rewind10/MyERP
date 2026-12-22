<?php

namespace App\Modules\Replenishment\Http\Controllers;

use App\Modules\Replenishment\Http\Requests\LineRequest;
use App\Modules\Replenishment\Http\Resources\ReplenishmentOrderResource;
use App\Modules\Replenishment\Http\Support\EditableDraft;
use App\Modules\Replenishment\Models\ReplenishmentOrder;
use App\Modules\Replenishment\Models\ReplenishmentOrderLine;
use Illuminate\Http\Request;

/**
 * Righe della bozza: aggiunta, modifica della quantità, rimozione. Solo l'agent che ha
 * creato la bozza (EditableDraft). Ogni risposta è il dettaglio aggiornato dell'ordine,
 * con i limiti ricalcolati.
 */
class ReplenishmentLineController
{
    /**
     * POST /api/v1/replenishment-orders/{order}/lines
     */
    public function store(LineRequest $request, ReplenishmentOrder $order): ReplenishmentOrderResource
    {
        EditableDraft::assert($order, $request->user());
        $order->lines()->create([
            'article_id' => $request->integer('article_id'),
            'quantity' => $request->validated('quantity'),
        ]);
        $order->touch();

        return ReplenishmentOrderController::detail($order);
    }

    /**
     * PUT /api/v1/replenishment-orders/{order}/lines/{line}
     */
    public function update(LineRequest $request, ReplenishmentOrder $order, ReplenishmentOrderLine $line): ReplenishmentOrderResource
    {
        EditableDraft::assert($order, $request->user());
        $line->update(['quantity' => $request->validated('quantity')]);
        $order->touch();

        return ReplenishmentOrderController::detail($order);
    }

    /**
     * DELETE /api/v1/replenishment-orders/{order}/lines/{line}
     */
    public function destroy(Request $request, ReplenishmentOrder $order, ReplenishmentOrderLine $line): ReplenishmentOrderResource
    {
        EditableDraft::assert($order, $request->user());
        $line->delete();
        $order->touch();

        return ReplenishmentOrderController::detail($order);
    }
}
