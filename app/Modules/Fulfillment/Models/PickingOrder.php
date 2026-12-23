<?php

namespace App\Modules\Fulfillment\Models;

use App\Core\Orders\Models\OrderDocument;
use App\Core\Orders\OrderStatus;
use App\Modules\Customers\Data\CustomerSummary;
use App\Modules\Fulfillment\Enums\PickingStatus;
use App\Modules\Fulfillment\Events\PickingOrderPrepared;
use App\Modules\Fulfillment\Events\PickingOrderRejected;
use App\Modules\Fulfillment\Events\PickingOrderShipped;
use App\Modules\Fulfillment\Events\PickingOrderStarted;
use App\Modules\Fulfillment\Events\PickingOrderSubmitted;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Ordine di prelievo: merce dalla giacenza dell'agent nel suo hub a un suo cliente
 * (colonne comuni in OrderDocument, flusso con OrderWorkflow del Core).
 *
 * @property PickingStatus $status
 * @property int $customer_id
 * @property string $ship_business_name
 * @property string $ship_address
 * @property string $ship_postal_code
 * @property string $ship_city
 * @property string $ship_province
 * @property Carbon|null $submitted_at
 * @property Carbon|null $started_at
 * @property Carbon|null $prepared_at
 * @property Carbon|null $shipped_at
 * @property Carbon|null $rejected_at
 * @property int|null $lines_count
 * @property-read Collection<int, PickingOrderLine> $lines
 * @property-read Collection<int, PickingStatusChange> $statusChanges
 */
#[Fillable([
    'year', 'sequence', 'number', 'agent_id', 'warehouse_id', 'customer_id',
    'ship_business_name', 'ship_address', 'ship_postal_code', 'ship_city', 'ship_province',
    'status', 'notes', 'rejection_reason',
    'submitted_at', 'started_at', 'prepared_at', 'shipped_at', 'rejected_at',
])]
class PickingOrder extends OrderDocument
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PickingStatus::class,
            'submitted_at' => 'datetime',
            'started_at' => 'datetime',
            'prepared_at' => 'datetime',
            'shipped_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public static function numberPrefix(): string
    {
        return 'PRE';
    }

    public static function draftStatus(): OrderStatus
    {
        return PickingStatus::Draft;
    }

    public static function referenceType(): string
    {
        return 'picking_order';
    }

    /**
     * Attributi del cliente di destinazione copiati nell'ordine (indirizzo di spedizione).
     *
     * @return array<string, mixed>
     */
    public static function customerAttributes(CustomerSummary $customer): array
    {
        return [
            'customer_id' => $customer->id,
            'ship_business_name' => $customer->businessName,
            'ship_address' => $customer->address,
            'ship_postal_code' => $customer->postalCode,
            'ship_city' => $customer->city,
            'ship_province' => $customer->province,
        ];
    }

    public function domainEvent(OrderStatus $to, ?int $userId): ?object
    {
        return match ($to) {
            PickingStatus::Submitted => new PickingOrderSubmitted($this->id, $userId),
            PickingStatus::InPreparation => new PickingOrderStarted($this->id, $userId),
            PickingStatus::Prepared => new PickingOrderPrepared($this->id, $userId),
            PickingStatus::Shipped => new PickingOrderShipped($this->id, $userId),
            PickingStatus::Rejected => new PickingOrderRejected($this->id, $userId),
            default => null,
        };
    }

    /**
     * @return HasMany<PickingOrderLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(PickingOrderLine::class, 'order_id')->orderBy('id');
    }

    /**
     * @return HasMany<PickingStatusChange, $this>
     */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(PickingStatusChange::class, 'order_id')->orderBy('id');
    }
}
