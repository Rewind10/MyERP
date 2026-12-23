<?php

namespace App\Modules\Replenishment\Enums;

use App\Core\Orders\OrderStatus;

/**
 * Stati dell'ordine di rifornimento e passaggi consentiti (ADR 0007).
 *
 *     draft → submitted → accepted → shipped → received
 *                       ↘ rejected
 *
 * Il valore stringa è quello salvato nella colonna replenishment_orders.status e
 * restituito dalle API.
 */
enum ReplenishmentStatus: string implements OrderStatus
{
    /** Bozza dell'agent: modificabile ed eliminabile (una sola per agent). */
    case Draft = 'draft';

    /** Inviato alla sede: l'agent non può più intervenire. */
    case Submitted = 'submitted';

    /** Accettato dall'admin: la merce è impegnata in sede. */
    case Accepted = 'accepted';

    /** Rifiutato dall'admin. */
    case Rejected = 'rejected';

    /** Spedito dalla sede: merce in transito verso l'hub. */
    case Shipped = 'shipped';

    /** Ricevuto dall'operator dell'hub: merce nella giacenza dell'agent. */
    case Received = 'received';

    /**
     * Stati raggiungibili da questo stato.
     *
     * @return list<self>
     */
    public function transitions(): array
    {
        return match ($this) {
            self::Draft => [self::Submitted],
            self::Submitted => [self::Accepted, self::Rejected],
            self::Accepted => [self::Shipped],
            self::Shipped => [self::Received],
            self::Rejected, self::Received => [],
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
     * Stati "in corso" che contano nel limite della giacenza massima dell'agent:
     * merce già chiesta (inviati, accettati) o in viaggio (spediti).
     *
     * @return list<self>
     */
    public static function inProgress(): array
    {
        return [self::Submitted, self::Accepted, self::Shipped];
    }

    /**
     * {@inheritDoc}
     */
    public function timestampColumn(): ?string
    {
        return match ($this) {
            self::Draft => null,
            self::Submitted => 'submitted_at',
            self::Accepted => 'accepted_at',
            self::Rejected => 'rejected_at',
            self::Shipped => 'shipped_at',
            self::Received => 'received_at',
        };
    }
}
