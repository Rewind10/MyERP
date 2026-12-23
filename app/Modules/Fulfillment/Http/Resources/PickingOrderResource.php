<?php

namespace App\Modules\Fulfillment\Http\Resources;

use App\Core\Orders\Http\OrderResource;
use App\Modules\Fulfillment\Enums\PickingStatus;
use App\Modules\Fulfillment\Http\Support\PickingAccess;
use App\Modules\Fulfillment\Models\PickingOrder;
use App\Modules\Fulfillment\Services\PickingLimits;
use Illuminate\Http\Request;

/**
 * Rappresentazione di un ordine di prelievo (campi comuni in OrderResource).
 *
 * In più: cliente di destinazione con l'indirizzo di spedizione copiato nell'ordine, date
 * di invio, inizio e fine preparazione, spedizione e rifiuto. Nel dettaglio della bozza
 * ogni riga indica il disponibile dell'agent per l'articolo.
 *
 * @mixin PickingOrder
 */
class PickingOrderResource extends OrderResource
{
    protected function dateFields(): array
    {
        return ['submitted_at', 'started_at', 'prepared_at', 'shipped_at', 'rejected_at'];
    }

    protected function actions(Request $request): array
    {
        return PickingAccess::actions($this->resource, $request->user());
    }

    protected function extraFields(Request $request): array
    {
        /** @var PickingOrder $order */
        $order = $this->resource;

        return [
            'customer' => [
                'id' => $order->customer_id,
                'business_name' => $order->ship_business_name,
                'address' => $order->ship_address,
                'postal_code' => $order->ship_postal_code,
                'city' => $order->ship_city,
                'province' => $order->ship_province,
            ],
        ];
    }

    protected function lineLimits(): array
    {
        /** @var PickingOrder $order */
        $order = $this->resource;
        if ($order->status !== PickingStatus::Draft) {
            return [];
        }

        return array_map(
            fn (string $available) => ['available' => $available],
            app(PickingLimits::class)->availableFor($order->agent_id, array_keys($order->quantities())),
        );
    }
}
