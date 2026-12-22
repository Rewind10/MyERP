<?php

namespace App\Modules\Replenishment\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Riga di un ordine di rifornimento: articolo e quantità richiesta.
 *
 * @property int $id
 * @property int $order_id
 * @property int $article_id
 * @property string $quantity
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ReplenishmentOrder $order
 */
#[Fillable(['order_id', 'article_id', 'quantity'])]
class ReplenishmentOrderLine extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['quantity' => 'decimal:3'];
    }

    /**
     * @return BelongsTo<ReplenishmentOrder, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(ReplenishmentOrder::class, 'order_id');
    }
}
