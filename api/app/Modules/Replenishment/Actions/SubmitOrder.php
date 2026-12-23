<?php

namespace App\Modules\Replenishment\Actions;

use App\Core\Orders\Exceptions\AgentWithoutWarehouseException;
use App\Core\Orders\Exceptions\EmptyOrderException;
use App\Core\Orders\OrderWorkflow;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Replenishment\Enums\ReplenishmentStatus;
use App\Modules\Replenishment\Exceptions\LimitExceededException;
use App\Modules\Replenishment\Models\ReplenishmentOrder;
use App\Modules\Replenishment\Services\ReplenishmentLimits;
use Illuminate\Support\Facades\DB;

/**
 * Caso d'uso: l'agent invia la bozza alla sede.
 *
 * Verifica che l'ordine abbia righe e che ognuna rientri nel doppio limite, aggiorna l'hub
 * di destinazione (quello attuale dell'agent) e assegna il numero leggibile con un
 * progressivo per anno (RIF-2026-00001). Nessun effetto sulle giacenze: la merce si
 * impegna all'accettazione.
 */
class SubmitOrder
{
    public function __construct(
        private readonly OrderWorkflow $workflow,
        private readonly ReplenishmentLimits $limits,
        private readonly UserDirectory $users,
    ) {}

    /**
     * @throws EmptyOrderException se l'ordine non ha righe
     * @throws LimitExceededException se una riga supera la quantità ordinabile
     * @throws AgentWithoutWarehouseException se l'agent non è più assegnato a un hub
     */
    public function execute(ReplenishmentOrder $order, ?int $userId): ReplenishmentOrder
    {
        return DB::transaction(function () use ($order, $userId) {
            $order = $this->workflow->lockFor($order, ReplenishmentStatus::Submitted);

            if ($order->lines->isEmpty()) {
                throw new EmptyOrderException;
            }
            $this->limits->assertWithin($order);

            return $this->workflow->transition($order, ReplenishmentStatus::Submitted, $userId, attributes: [
                'warehouse_id' => $this->users->warehouseOf($order->agent_id) ?? throw new AgentWithoutWarehouseException,
                ...$this->workflow->nextNumber($order),
            ]);
        });
    }
}
