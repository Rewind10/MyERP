<?php

namespace App\Modules\Replenishment\Services;

use App\Modules\Replenishment\Enums\ReplenishmentStatus;
use App\Modules\Replenishment\Events\ReplenishmentOrderAccepted;
use App\Modules\Replenishment\Events\ReplenishmentOrderReceived;
use App\Modules\Replenishment\Events\ReplenishmentOrderRejected;
use App\Modules\Replenishment\Events\ReplenishmentOrderShipped;
use App\Modules\Replenishment\Events\ReplenishmentOrderSubmitted;
use App\Modules\Replenishment\Exceptions\InvalidTransitionException;
use App\Modules\Replenishment\Models\ReplenishmentOrder;
use App\Modules\Replenishment\Models\ReplenishmentStatusChange;

/**
 * Passaggi di stato degli ordini di rifornimento (ADR 0007, 0008), comuni a tutte le Actions:
 * verifica del passaggio, aggiornamento di stato e data, storico ed evento di dominio
 * (inviato dopo il commit).
 */
class OrderWorkflow
{
    /**
     * Blocca l'ordine per l'aggiornamento e verifica che il passaggio sia consentito.
     * Va chiamato dentro la transazione dell'Action, prima di ogni altra modifica:
     * due richieste contemporanee sullo stesso ordine si eseguono una dopo l'altra e la
     * seconda trova lo stato già cambiato.
     *
     * @throws InvalidTransitionException se il passaggio non è consentito
     */
    public function lockFor(ReplenishmentOrder $order, ReplenishmentStatus $to): ReplenishmentOrder
    {
        $locked = ReplenishmentOrder::query()->with('lines')->lockForUpdate()->findOrFail($order->id);

        if (! $locked->status->canTransitionTo($to)) {
            throw new InvalidTransitionException($locked->status, $to);
        }

        return $locked;
    }

    /**
     * Esegue il passaggio: stato, data del passaggio e altri attributi, storico ed evento.
     *
     * @param  array<string, mixed>  $attributes  altri attributi da salvare (es. motivo del rifiuto)
     */
    public function transition(
        ReplenishmentOrder $order,
        ReplenishmentStatus $to,
        ?int $userId,
        ?string $note = null,
        array $attributes = [],
    ): ReplenishmentOrder {
        $from = $order->status;
        $column = $to->timestampColumn();

        $order->update([...$attributes, 'status' => $to, ...($column !== null ? [$column => now()] : [])]);

        ReplenishmentStatusChange::query()->create([
            'order_id' => $order->id,
            'from_status' => $from,
            'to_status' => $to,
            'user_id' => $userId,
            'note' => $note,
        ]);

        match ($to) {
            ReplenishmentStatus::Submitted => ReplenishmentOrderSubmitted::dispatch($order->id, $userId),
            ReplenishmentStatus::Accepted => ReplenishmentOrderAccepted::dispatch($order->id, $userId),
            ReplenishmentStatus::Rejected => ReplenishmentOrderRejected::dispatch($order->id, $userId),
            ReplenishmentStatus::Shipped => ReplenishmentOrderShipped::dispatch($order->id, $userId),
            ReplenishmentStatus::Received => ReplenishmentOrderReceived::dispatch($order->id, $userId),
            ReplenishmentStatus::Draft => null,
        };

        return $order;
    }
}
