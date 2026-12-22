<?php

namespace App\Modules\Replenishment\Models;

use App\Modules\Replenishment\Enums\ReplenishmentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Ordine di rifornimento di un agent alla sede centrale.
 *
 * Lo stato cambia solo tramite le Actions del modulo (OrderWorkflow), che verificano il
 * passaggio, registrano lo storico ed emettono l'evento di dominio: mai con update diretti.
 *
 * @property int $id
 * @property int|null $year
 * @property int|null $sequence
 * @property string|null $number
 * @property int $agent_id
 * @property int $warehouse_id
 * @property ReplenishmentStatus $status
 * @property string|null $notes
 * @property string|null $rejection_reason
 * @property Carbon|null $submitted_at
 * @property Carbon|null $accepted_at
 * @property Carbon|null $rejected_at
 * @property Carbon|null $shipped_at
 * @property Carbon|null $received_at
 * @property int|null $lines_count
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, ReplenishmentOrderLine> $lines
 * @property-read Collection<int, ReplenishmentStatusChange> $statusChanges
 */
#[Fillable([
    'year', 'sequence', 'number', 'agent_id', 'warehouse_id', 'status', 'notes', 'rejection_reason',
    'submitted_at', 'accepted_at', 'rejected_at', 'shipped_at', 'received_at',
])]
class ReplenishmentOrder extends Model
{
    /** Tipo di riferimento usato nei movimenti di magazzino causati dall'ordine. */
    public const REFERENCE_TYPE = 'replenishment_order';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ReplenishmentStatus::class,
            'submitted_at' => 'datetime',
            'accepted_at' => 'datetime',
            'rejected_at' => 'datetime',
            'shipped_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    /**
     * Righe dell'ordine, in ordine di inserimento.
     *
     * @return HasMany<ReplenishmentOrderLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(ReplenishmentOrderLine::class, 'order_id')->orderBy('id');
    }

    /**
     * Storico dei cambi di stato, dal più vecchio.
     *
     * @return HasMany<ReplenishmentStatusChange, $this>
     */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(ReplenishmentStatusChange::class, 'order_id')->orderBy('id');
    }

    /**
     * Quantità delle righe per id dell'articolo (per le operazioni di magazzino).
     *
     * @return array<int, string>
     */
    public function quantities(): array
    {
        return $this->lines->mapWithKeys(fn (ReplenishmentOrderLine $line) => [$line->article_id => $line->quantity])->all();
    }
}
