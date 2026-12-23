<?php

namespace App\Modules\Fulfillment\Http\Support;

use App\Modules\Fulfillment\Enums\PickingStatus;
use App\Modules\Fulfillment\Models\PickingOrder;
use App\Modules\Identity\Contracts\UserDirectory;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * Chi vede gli ordini di prelievo e quali azioni può eseguire su ciascuno.
 *
 * - agent (create-picking): solo i propri ordini, bozza compresa; modifica, elimina e
 *   invia la bozza;
 * - operator (process-picking): gli ordini del proprio hub tranne le bozze; avvia la
 *   preparazione, segna come preparato, spedisce, rifiuta (solo se inviato);
 * - admin: tutti gli ordini tranne le bozze, in sola lettura.
 *
 * Un ordine fuori dalla propria visibilità risponde 404, come se non esistesse.
 */
final class PickingAccess
{
    /**
     * Query degli ordini visibili all'utente.
     *
     * @return Builder<PickingOrder>
     */
    public static function visibleTo(?Authenticatable $user): Builder
    {
        $query = PickingOrder::query();
        $userId = (int) $user?->getAuthIdentifier();
        $gate = Gate::forUser($user);

        if ($gate->allows('create-picking')) {
            return $query->where('agent_id', $userId);
        }

        $query->where('status', '!=', PickingStatus::Draft);

        if ($gate->allows('process-picking')) {
            // Operator senza hub assegnato: nessun ordine (warehouse_id 0 non esiste).
            return $query->where('warehouse_id', app(UserDirectory::class)->warehouseOf($userId) ?? 0);
        }

        return $query;
    }

    /**
     * Azioni che l'utente può eseguire sull'ordine nello stato attuale, per il front-end:
     * edit (righe, cliente e note), delete, submit, start, prepare, ship, reject.
     * Il back-end le ricontrolla comunque a ogni richiesta.
     *
     * @return list<string>
     */
    public static function actions(PickingOrder $order, ?Authenticatable $user): array
    {
        $gate = Gate::forUser($user);
        $isOwner = $order->agent_id === (int) $user?->getAuthIdentifier();
        $operator = $gate->allows('process-picking');

        return match (true) {
            $order->status === PickingStatus::Draft && $isOwner && $gate->allows('create-picking') => ['edit', 'delete', 'submit'],
            $order->status === PickingStatus::Submitted && $operator => ['start', 'reject'],
            $order->status === PickingStatus::InPreparation && $operator => ['prepare'],
            $order->status === PickingStatus::Prepared && $operator => ['ship'],
            default => [],
        };
    }
}
