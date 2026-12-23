<?php

namespace App\Modules\Fulfillment\Enums;

use App\Core\Orders\OrderStatus;

/**
 * Stati dell'ordine di prelievo e passaggi consentiti (ADR 0007).
 *
 *     draft → submitted → in_preparation → prepared → shipped
 *                       ↘ rejected
 *
 * Il valore stringa è quello salvato nella colonna picking_orders.status e restituito
 * dalle API.
 */
enum PickingStatus: string implements OrderStatus
{
    /** Bozza dell'agent: modificabile ed eliminabile (una sola per agent). */
    case Draft = 'draft';

    /** Inviato all'hub: merce impegnata nella giacenza dell'agent. */
    case Submitted = 'submitted';

    /** Preso in carico dall'operator dell'hub. */
    case InPreparation = 'in_preparation';

    /** Preparato e pronto per la spedizione. */
    case Prepared = 'prepared';

    /** Spedito al cliente: merce uscita dall'hub. */
    case Shipped = 'shipped';

    /** Rifiutato dall'operator (solo finché è inviato): merce liberata. */
    case Rejected = 'rejected';

    /**
     * Stati raggiungibili da questo stato.
     *
     * @return list<self>
     */
    public function transitions(): array
    {
        return match ($this) {
            self::Draft => [self::Submitted],
            self::Submitted => [self::InPreparation, self::Rejected],
            self::InPreparation => [self::Prepared],
            self::Prepared => [self::Shipped],
            self::Shipped, self::Rejected => [],
        };
    }

    /**
     * {@inheritDoc}
     */
    public function canTransitionTo(OrderStatus $next): bool
    {
        return in_array($next, $this->transitions(), true);
    }

    /**
     * {@inheritDoc}
     */
    public function isDraft(): bool
    {
        return $this === self::Draft;
    }

    /**
     * {@inheritDoc}
     */
    public function timestampColumn(): ?string
    {
        return match ($this) {
            self::Draft => null,
            self::Submitted => 'submitted_at',
            self::InPreparation => 'started_at',
            self::Prepared => 'prepared_at',
            self::Shipped => 'shipped_at',
            self::Rejected => 'rejected_at',
        };
    }
}
