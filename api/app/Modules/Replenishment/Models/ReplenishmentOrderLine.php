<?php

namespace App\Modules\Replenishment\Models;

use App\Core\Orders\Models\OrderLine;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riga di un ordine di rifornimento: articolo e quantità richiesta (colonne in OrderLine).
 *
 * @property-read ReplenishmentOrder $order
 */
class ReplenishmentOrderLine extends OrderLine
{
    /**
     * @return BelongsTo<ReplenishmentOrder, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(ReplenishmentOrder::class, 'order_id');
    }
}
