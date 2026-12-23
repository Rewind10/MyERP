<?php

namespace App\Modules\Fulfillment\Actions;

use App\Core\Orders\OrderWorkflow;
use App\Modules\Fulfillment\Enums\PickingStatus;
use App\Modules\Fulfillment\Models\PickingOrder;
use App\Modules\Inventory\Contracts\StockLedger;
use Illuminate\Support\Facades\DB;

/**
 * Caso d'uso: l'operator spedisce al cliente l'ordine preparato. La merce impegnata esce
 * dalla giacenza dell'agent (giacenza − e impegnato −). Nella demo la spedizione è sempre
 * completa (niente spedizioni parziali).
 */
class ShipPickingOrder
{
    public function __construct(
        private readonly OrderWorkflow $workflow,
        private readonly StockLedger $stock,
    ) {}

    public function execute(PickingOrder $order, ?int $userId): PickingOrder
    {
        return DB::transaction(function () use ($order, $userId) {
            $order = $this->workflow->lockFor($order, PickingStatus::Shipped);

            $this->stock->shipFromHub($order->warehouse_id, $order->agent_id, $order->quantities(), PickingOrder::referenceType(), $order->id, $userId);

            return $this->workflow->transition($order, PickingStatus::Shipped, $userId);
        });
    }
}
