<?php

namespace App\Modules\Fulfillment\Exceptions;

use App\Core\Exceptions\DomainException;

/**
 * Il cliente dell'ordine non è più attivo o non è più associato all'agent.
 */
class CustomerNotAvailableException extends DomainException
{
    public function errorCode(): string
    {
        return 'customer_not_available';
    }
}
