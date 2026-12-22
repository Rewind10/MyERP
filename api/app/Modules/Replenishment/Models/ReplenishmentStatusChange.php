<?php

namespace App\Modules\Replenishment\Models;

use App\Modules\Replenishment\Enums\ReplenishmentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Cambio di stato di un ordine di rifornimento (storico in sola aggiunta, ADR 0007).
 *
 * @property int $id
 * @property int $order_id
 * @property ReplenishmentStatus|null $from_status
 * @property ReplenishmentStatus $to_status
 * @property int|null $user_id
 * @property string|null $note
 * @property Carbon $created_at
 */
#[Fillable(['order_id', 'from_status', 'to_status', 'user_id', 'note'])]
class ReplenishmentStatusChange extends Model
{
    /** Il cambio di stato ha solo la data di registrazione. */
    public const UPDATED_AT = null;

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
