<?php

namespace App\Modules\Replenishment\Exceptions;

use App\Core\Exceptions\DomainException;

/**
 * L'ordine non è più una bozza: righe, note ed eliminazione non sono più consentite.
 */
class OrderNotEditableException extends DomainException
{
    public function errorCode(): string
    {
        return 'order_not_editable';
    }
}
