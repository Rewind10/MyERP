<?php

namespace App\Modules\Replenishment\Http\Support;

use App\Modules\Replenishment\Enums\ReplenishmentStatus;
use App\Modules\Replenishment\Exceptions\OrderNotEditableException;
use App\Modules\Replenishment\Models\ReplenishmentOrder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Regola comune alle modifiche della bozza (note, righe, eliminazione): solo l'agent che
 * l'ha creata e solo finché l'ordine è in bozza.
 */
final class EditableDraft
{
    /**
     * @throws AuthorizationException se l'utente non è l'agent dell'ordine (403)
     * @throws OrderNotEditableException se l'ordine non è più una bozza (409)
     */
    public static function assert(ReplenishmentOrder $order, ?Authenticatable $user): void
    {
        if ($order->agent_id !== (int) $user?->getAuthIdentifier()) {
            throw new AuthorizationException;
        }
        if ($order->status !== ReplenishmentStatus::Draft) {
            throw new OrderNotEditableException;
        }
    }
}
