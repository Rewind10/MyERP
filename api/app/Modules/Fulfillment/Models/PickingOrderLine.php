<?php

namespace App\Modules\Fulfillment\Models;

use App\Core\Orders\Models\OrderLine;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riga di un ordine di prelievo: articolo e quantità (colonne in OrderLine).
 *
 * @property-read PickingOrder $order
 */
class PickingOrderLine extends OrderLine
{
    /**
     * @return BelongsTo<PickingOrder, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(PickingOrder::class, 'order_id');
    }
}
