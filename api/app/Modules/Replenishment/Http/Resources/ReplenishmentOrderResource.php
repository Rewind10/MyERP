<?php

namespace App\Modules\Replenishment\Http\Resources;

use App\Core\Orders\Http\OrderResource;
use App\Modules\Replenishment\Data\LineLimit;
use App\Modules\Replenishment\Enums\ReplenishmentStatus;
use App\Modules\Replenishment\Http\Support\OrderAccess;
use App\Modules\Replenishment\Models\ReplenishmentOrder;
use App\Modules\Replenishment\Services\ReplenishmentLimits;
use Illuminate\Http\Request;

/**
 * Rappresentazione di un ordine di rifornimento (campi comuni in OrderResource).
 *
 * Date dei passaggi: invio, accettazione, rifiuto, spedizione, ricevimento. Nel dettaglio,
 * finché l'ordine è in bozza o inviato, ogni riga indica quanto è ancora ordinabile
 * (doppio limite, ReplenishmentLimits).
 *
 * @mixin ReplenishmentOrder
 */
class ReplenishmentOrderResource extends OrderResource
{
    protected function dateFields(): array
    {
        return ['submitted_at', 'accepted_at', 'rejected_at', 'shipped_at', 'received_at'];
    }

    protected function actions(Request $request): array
    {
        return OrderAccess::actions($this->resource, $request->user());
    }

    protected function lineLimits(): array
    {
        /** @var ReplenishmentOrder $order */
        $order = $this->resource;
        if (! in_array($order->status, [ReplenishmentStatus::Draft, ReplenishmentStatus::Submitted], true)) {
            return [];
        }

        return array_map(
            fn (LineLimit $limit) => $limit->toArray(),
            app(ReplenishmentLimits::class)->forAgent($order->agent_id, array_keys($order->quantities()), $order->id),
        );
    }
}
