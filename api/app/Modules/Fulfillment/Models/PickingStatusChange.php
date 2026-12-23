<?php

namespace App\Modules\Fulfillment\Models;

use App\Core\Orders\Models\OrderStatusChange;
use App\Modules\Fulfillment\Enums\PickingStatus;

/**
 * Cambio di stato di un ordine di prelievo (storico in sola aggiunta, ADR 0007).
 *
 * @property PickingStatus|null $from_status
 * @property PickingStatus $to_status
 */
class PickingStatusChange extends OrderStatusChange
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => PickingStatus::class,
            'to_status' => PickingStatus::class,
            'created_at' => 'datetime',
        ];
    }
}
