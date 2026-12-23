<?php

namespace App\Modules\Replenishment\Http\Support;

use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Replenishment\Enums\ReplenishmentStatus;
use App\Modules\Replenishment\Models\ReplenishmentOrder;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * Chi vede gli ordini di rifornimento e quali azioni può eseguire su ciascuno.
 *
 * - admin (manage-replenishment): tutti gli ordini tranne le bozze degli agent; accetta,
 *   rifiuta e spedisce;
 * - agent (create-replenishment): solo i propri ordini, bozza compresa; modifica, elimina
 *   e invia la bozza;
 * - operator (receive-replenishment): gli ordini destinati al proprio hub dalla spedizione
 *   in poi; conferma il ricevimento.
 *
 * Un ordine fuori dalla propria visibilità risponde 404, come se non esistesse.
 */
final class OrderAccess
{
    /**
     * Query degli ordini visibili all'utente.
     *
     * @return Builder<ReplenishmentOrder>
     */
    public static function visibleTo(?Authenticatable $user): Builder
    {
        $query = ReplenishmentOrder::query();
        $userId = (int) $user?->getAuthIdentifier();

        if (Gate::forUser($user)->allows('manage-replenishment')) {
            return $query->where('status', '!=', ReplenishmentStatus::Draft);
        }

        if (Gate::forUser($user)->allows('create-replenishment')) {
            return $query->where('agent_id', $userId);
        }

        // Operator senza hub assegnato: nessun ordine (warehouse_id 0 non esiste).
        return $query
            ->where('warehouse_id', app(UserDirectory::class)->warehouseOf($userId) ?? 0)
            ->whereIn('status', [ReplenishmentStatus::Shipped, ReplenishmentStatus::Received]);
    }

    /**
     * Azioni che l'utente può eseguire sull'ordine nello stato attuale, per il front-end:
     * edit (righe e note), delete, submit, accept, reject, ship, receive.
     * Il back-end le ricontrolla comunque a ogni richiesta.
     *
     * @return list<string>
     */
    public static function actions(ReplenishmentOrder $order, ?Authenticatable $user): array
    {
        $gate = Gate::forUser($user);
        $isOwner = $order->agent_id === (int) $user?->getAuthIdentifier();

        return match (true) {
            $order->status === ReplenishmentStatus::Draft && $isOwner && $gate->allows('create-replenishment') => ['edit', 'delete', 'submit'],
            $order->status === ReplenishmentStatus::Submitted && $gate->allows('manage-replenishment') => ['accept', 'reject'],
            $order->status === ReplenishmentStatus::Accepted && $gate->allows('manage-replenishment') => ['ship'],
            $order->status === ReplenishmentStatus::Shipped && $gate->allows('receive-replenishment') => ['receive'],
            default => [],
        };
    }
}
