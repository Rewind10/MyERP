<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Inventory\Enums\AdjustmentReason;
use App\Modules\Inventory\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Movimento di magazzino (ADR 0006): registro in sola aggiunta, scritto da
 * StockService nella stessa transazione della variazione di giacenza.
 *
 * Non ha updated_at: un movimento non si modifica né si elimina.
 *
 * @property int $id
 * @property int $stock_level_id
 * @property int $article_id
 * @property int|null $warehouse_id
 * @property int|null $agent_id
 * @property StockMovementType $type
 * @property AdjustmentReason|null $reason
 * @property string $on_hand_change
 * @property string $reserved_change
 * @property string $on_hand_after
 * @property string|null $note
 * @property string|null $reference_type
 * @property int|null $reference_id
 * @property int|null $user_id
 * @property Carbon $created_at
 * @property-read Warehouse|null $warehouse
 */
#[Fillable([
    'stock_level_id', 'article_id', 'warehouse_id', 'agent_id', 'type', 'reason',
    'on_hand_change', 'reserved_change', 'on_hand_after', 'note', 'reference_type', 'reference_id', 'user_id',
])]
class StockMovement extends Model
{
    /** Il movimento ha solo la data di registrazione. */
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'reason' => AdjustmentReason::class,
            'on_hand_change' => 'decimal:3',
            'reserved_change' => 'decimal:3',
            'on_hand_after' => 'decimal:3',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Hub del movimento (vuoto per la sede).
     *
     * @return BelongsTo<Warehouse, $this>
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}
