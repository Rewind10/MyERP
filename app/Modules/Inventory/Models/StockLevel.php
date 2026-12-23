<?php

namespace App\Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Giacenza di un articolo in un'ubicazione (ADR 0006): la sede centrale
 * (warehouse_id e agent_id vuoti) o un hub, suddiviso per agent.
 *
 * Le quantità si modificano solo tramite StockService, in transazione e con la riga
 * bloccata, insieme al movimento che ne tiene traccia: mai con update diretti.
 * `available` è calcolata dal database (giacenza − impegnato).
 *
 * @property int $id
 * @property int $article_id
 * @property int|null $warehouse_id
 * @property int|null $agent_id
 * @property string $on_hand
 * @property string $reserved
 * @property string $available
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Warehouse|null $warehouse
 */
#[Fillable(['article_id', 'warehouse_id', 'agent_id', 'on_hand', 'reserved'])]
class StockLevel extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['on_hand' => 'decimal:3', 'reserved' => 'decimal:3', 'available' => 'decimal:3'];
    }

    /**
     * Hub della giacenza (vuoto per la sede).
     *
     * @return BelongsTo<Warehouse, $this>
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Solo le giacenze della sede centrale.
     *
     * @param  Builder<StockLevel>  $query
     */
    public function scopeHeadquarters(Builder $query): void
    {
        $query->whereNull('warehouse_id')->whereNull('agent_id');
    }

    /**
     * Indica se la giacenza è della sede centrale.
     */
    public function isHeadquarters(): bool
    {
        return $this->warehouse_id === null;
    }
}
