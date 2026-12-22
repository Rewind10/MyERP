<?php

namespace App\Modules\Replenishment\Exceptions;

use App\Core\Exceptions\DomainException;

/**
 * Un ordine senza righe non può essere inviato.
 */
class EmptyOrderException extends DomainException
{
    public function errorCode(): string
    {
        return 'order_empty';
    }
}
