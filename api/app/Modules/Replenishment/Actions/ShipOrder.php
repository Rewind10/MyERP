<?php

namespace App\Modules\Replenishment\Actions;

use App\Modules\Inventory\Contracts\StockLedger;
use App\Modules\Replenishment\Enums\ReplenishmentStatus;
use App\Modules\Replenishment\Models\ReplenishmentOrder;
use App\Modules\Replenishment\Services\OrderWorkflow;
use Illuminate\Support\Facades\DB;

/**
 * Caso d'uso: l'admin spedisce l'ordine accettato. La merce impegnata esce dalla sede
 * (giacenza − e impegnato −) e risulta in transito verso l'hub fino al ricevimento.
 */
class ShipOrder
{
    public function __construct(
        private readonly OrderWorkflow $workflow,
        private readonly StockLedger $stock,
    ) {}

    public function execute(ReplenishmentOrder $order, ?int $userId): ReplenishmentOrder
    {
        return DB::transaction(function () use ($order, $userId) {
            $order = $this->workflow->lockFor($order, ReplenishmentStatus::Shipped);

            $this->stock->shipFromHeadquarters($order->quantities(), ReplenishmentOrder::REFERENCE_TYPE, $order->id, $userId);

            return $this->workflow->transition($order, ReplenishmentStatus::Shipped, $userId);
        });
    }
}
