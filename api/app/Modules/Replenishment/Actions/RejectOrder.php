<?php

namespace App\Modules\Replenishment\Actions;

use App\Modules\Replenishment\Enums\ReplenishmentStatus;
use App\Modules\Replenishment\Models\ReplenishmentOrder;
use App\Modules\Replenishment\Services\OrderWorkflow;
use Illuminate\Support\Facades\DB;

/**
 * Caso d'uso: l'admin rifiuta l'ordine intero, con un motivo facoltativo.
 * Nessun effetto sulle giacenze: la merce non era ancora impegnata.
 */
class RejectOrder
{
    public function __construct(private readonly OrderWorkflow $workflow) {}

    public function execute(ReplenishmentOrder $order, ?string $reason, ?int $userId): ReplenishmentOrder
    {
        return DB::transaction(function () use ($order, $reason, $userId) {
            $order = $this->workflow->lockFor($order, ReplenishmentStatus::Rejected);

            return $this->workflow->transition($order, ReplenishmentStatus::Rejected, $userId, $reason, [
                'rejection_reason' => $reason,
            ]);
        });
    }
}
