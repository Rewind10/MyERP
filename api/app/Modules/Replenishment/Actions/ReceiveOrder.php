<?php

namespace App\Modules\Replenishment\Actions;

use App\Modules\Inventory\Contracts\StockLedger;
use App\Modules\Replenishment\Enums\ReplenishmentStatus;
use App\Modules\Replenishment\Models\ReplenishmentOrder;
use App\Modules\Replenishment\Services\OrderWorkflow;
use Illuminate\Support\Facades\DB;

/**
 * Caso d'uso: l'operator dell'hub conferma il ricevimento dell'ordine spedito. Solo ora la
 * merce entra nella giacenza dell'agent. Nella demo il ricevimento è sempre completo
 * (nessuna gestione di merce mancante o danneggiata).
 */
class ReceiveOrder
{
    public function __construct(
        private readonly OrderWorkflow $workflow,
        private readonly StockLedger $stock,
    ) {}

    public function execute(ReplenishmentOrder $order, ?int $userId): ReplenishmentOrder
    {
        return DB::transaction(function () use ($order, $userId) {
            $order = $this->workflow->lockFor($order, ReplenishmentStatus::Received);

            $this->stock->receiveAtHub(
                $order->warehouse_id,
                $order->agent_id,
                $order->quantities(),
                ReplenishmentOrder::REFERENCE_TYPE,
                $order->id,
                $userId,
            );

            return $this->workflow->transition($order, ReplenishmentStatus::Received, $userId);
        });
    }
}
