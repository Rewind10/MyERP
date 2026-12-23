<?php

namespace App\Modules\Replenishment\Models;

use App\Core\Orders\Models\OrderDocument;
use App\Core\Orders\OrderStatus;
use App\Modules\Replenishment\Enums\ReplenishmentStatus;
use App\Modules\Replenishment\Events\ReplenishmentOrderAccepted;
use App\Modules\Replenishment\Events\ReplenishmentOrderReceived;
use App\Modules\Replenishment\Events\ReplenishmentOrderRejected;
use App\Modules\Replenishment\Events\ReplenishmentOrderShipped;
use App\Modules\Replenishment\Events\ReplenishmentOrderSubmitted;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Ordine di rifornimento di un agent alla sede centrale (colonne comuni in OrderDocument).
 *
 * Lo stato cambia solo tramite le Actions del modulo, che usano OrderWorkflow del Core:
 * verifica del passaggio, storico ed evento di dominio. Mai con update diretti.
 *
 * @property ReplenishmentStatus $status
 * @property Carbon|null $submitted_at
 * @property Carbon|null $accepted_at
 * @property Carbon|null $rejected_at
 * @property Carbon|null $shipped_at
 * @property Carbon|null $received_at
 * @property int|null $lines_count
 * @property-read Collection<int, ReplenishmentOrderLine> $lines
 * @property-read Collection<int, ReplenishmentStatusChange> $statusChanges
 */
#[Fillable([
    'year', 'sequence', 'number', 'agent_id', 'warehouse_id', 'status', 'notes', 'rejection_reason',
    'submitted_at', 'accepted_at', 'rejected_at', 'shipped_at', 'received_at',
])]
class ReplenishmentOrder extends OrderDocument
{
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

    public static function numberPrefix(): string
    {
        return 'RIF';
    }

    public static function draftStatus(): OrderStatus
    {
        return ReplenishmentStatus::Draft;
    }

    public static function referenceType(): string
    {
        return 'replenishment_order';
    }

    public function domainEvent(OrderStatus $to, ?int $userId): ?object
    {
        return match ($to) {
            ReplenishmentStatus::Submitted => new ReplenishmentOrderSubmitted($this->id, $userId),
            ReplenishmentStatus::Accepted => new ReplenishmentOrderAccepted($this->id, $userId),
            ReplenishmentStatus::Rejected => new ReplenishmentOrderRejected($this->id, $userId),
            ReplenishmentStatus::Shipped => new ReplenishmentOrderShipped($this->id, $userId),
            ReplenishmentStatus::Received => new ReplenishmentOrderReceived($this->id, $userId),
            default => null,
        };
    }

    /**
     * @return HasMany<ReplenishmentOrderLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(ReplenishmentOrderLine::class, 'order_id')->orderBy('id');
    }

    /**
     * @return HasMany<ReplenishmentStatusChange, $this>
     */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(ReplenishmentStatusChange::class, 'order_id')->orderBy('id');
    }
}
