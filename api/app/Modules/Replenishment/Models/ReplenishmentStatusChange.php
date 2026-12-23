<?php

namespace App\Modules\Replenishment\Models;

use App\Core\Orders\Models\OrderStatusChange;
use App\Modules\Replenishment\Enums\ReplenishmentStatus;

/**
 * Cambio di stato di un ordine di rifornimento (storico in sola aggiunta, ADR 0007).
 *
 * @property ReplenishmentStatus|null $from_status
 * @property ReplenishmentStatus $to_status
 */
class ReplenishmentStatusChange extends OrderStatusChange
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => ReplenishmentStatus::class,
            'to_status' => ReplenishmentStatus::class,
            'created_at' => 'datetime',
        ];
    }
}
