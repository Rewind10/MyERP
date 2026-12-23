<?php

namespace App\Core\Orders\Exceptions;

use App\Core\Exceptions\DomainException;
use App\Core\Orders\OrderStatus;
use BackedEnum;

/**
 * Passaggio di stato non consentito dallo stato attuale dell'ordine (ADR 0007).
 */
class InvalidTransitionException extends DomainException
{
    public function __construct(
        private readonly OrderStatus $from,
        private readonly OrderStatus $to,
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
        return ['status' => self::value($this->from), 'requested' => self::value($this->to)];
    }

    /**
     * Valore dello stato come restituito dalle API.
     */
    private static function value(OrderStatus $status): string
    {
        return $status instanceof BackedEnum ? (string) $status->value : '';
    }
}
