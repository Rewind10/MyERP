<?php

namespace App\Modules\Replenishment\Actions;

use App\Modules\Inventory\Contracts\StockLedger;
use App\Modules\Inventory\Exceptions\InsufficientStockException;
use App\Modules\Replenishment\Enums\ReplenishmentStatus;
use App\Modules\Replenishment\Exceptions\LimitExceededException;
use App\Modules\Replenishment\Models\ReplenishmentOrder;
use App\Modules\Replenishment\Services\OrderWorkflow;
use App\Modules\Replenishment\Services\ReplenishmentLimits;
use Illuminate\Support\Facades\DB;

/**
 * Caso d'uso: l'admin accetta l'ordine intero (nessuna approvazione parziale).
 *
 * Ricontrolla il doppio limite (giacenze e altri ordini possono essere cambiati dall'invio)
 * e impegna la merce in sede tramite il contratto StockLedger di Inventory, che rifà il
 * controllo del disponibile con le righe di giacenza bloccate.
 */
class AcceptOrder
{
    public function __construct(
        private readonly OrderWorkflow $workflow,
        private readonly ReplenishmentLimits $limits,
        private readonly StockLedger $stock,
    ) {}

    /**
     * @throws LimitExceededException se una riga non rientra più nel doppio limite
     * @throws InsufficientStockException se nel frattempo il disponibile della sede è sceso
     */
    public function execute(ReplenishmentOrder $order, ?int $userId): ReplenishmentOrder
    {
        return DB::transaction(function () use ($order, $userId) {
            $order = $this->workflow->lockFor($order, ReplenishmentStatus::Accepted);
            $this->limits->assertWithin($order);

            $this->stock->reserveAtHeadquarters($order->quantities(), ReplenishmentOrder::REFERENCE_TYPE, $order->id, $userId);

            return $this->workflow->transition($order, ReplenishmentStatus::Accepted, $userId);
        });
    }
}
