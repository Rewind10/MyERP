<?php

namespace App\Modules\Fulfillment\Actions;

use App\Core\Orders\OrderWorkflow;
use App\Modules\Fulfillment\Enums\PickingStatus;
use App\Modules\Fulfillment\Models\PickingOrder;
use App\Modules\Inventory\Contracts\StockLedger;
use Illuminate\Support\Facades\DB;

/**
 * Caso d'uso: l'operator rifiuta l'ordine finché è "inviato", con un motivo facoltativo.
 * La merce impegnata all'invio torna disponibile nella giacenza dell'agent.
 */
class RejectPickingOrder
{
    public function __construct(
        private readonly OrderWorkflow $workflow,
        private readonly StockLedger $stock,
    ) {}

    public function execute(PickingOrder $order, ?string $reason, ?int $userId): PickingOrder
    {
        return DB::transaction(function () use ($order, $reason, $userId) {
            $order = $this->workflow->lockFor($order, PickingStatus::Rejected);

            $this->stock->releaseAtHub($order->warehouse_id, $order->agent_id, $order->quantities(), PickingOrder::referenceType(), $order->id, $userId);

            return $this->workflow->transition($order, PickingStatus::Rejected, $userId, $reason, [
                'rejection_reason' => $reason,
            ]);
        });
    }
}
