<?php

namespace App\Modules\Fulfillment\Actions;

use App\Core\Orders\OrderWorkflow;
use App\Modules\Fulfillment\Enums\PickingStatus;
use App\Modules\Fulfillment\Models\PickingOrder;
use Illuminate\Support\Facades\DB;

/**
 * Caso d'uso: l'operator fa avanzare la lavorazione senza effetti sulle giacenze,
 * "avvia la preparazione" (in_preparation) o "segna come preparato" (prepared).
 * Lo stesso codice serve i due passaggi; lo stato di partenza lo verifica OrderWorkflow.
 */
class AdvancePickingOrder
{
    public function __construct(private readonly OrderWorkflow $workflow) {}

    public function execute(PickingOrder $order, PickingStatus $to, ?int $userId): PickingOrder
    {
        return DB::transaction(function () use ($order, $to, $userId) {
            $order = $this->workflow->lockFor($order, $to);

            return $this->workflow->transition($order, $to, $userId);
        });
    }
}
