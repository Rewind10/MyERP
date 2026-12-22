<?php

namespace App\Modules\Replenishment\Exceptions;

use App\Core\Exceptions\DomainException;
use App\Modules\Replenishment\Enums\ReplenishmentStatus;

/**
 * Passaggio di stato non consentito dallo stato attuale dell'ordine (ADR 0007).
 */
class InvalidTransitionException extends DomainException
{
    public function __construct(
        private readonly ReplenishmentStatus $from,
        private readonly ReplenishmentStatus $to,
    ) {
        parent::__construct();
    }

    public function errorCode(): string
    {
        return 'invalid_transition';
    }

    /**
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return ['status' => $this->from->value, 'requested' => $this->to->value];
    }
}
