<?php

namespace App\Modules\Inventory\Exceptions;

use App\Core\Exceptions\DomainException;

/**
 * La quantità contata coincide con la giacenza registrata: non c'è nulla da rettificare.
 */
class AdjustmentWithoutChangeException extends DomainException
{
    public function errorCode(): string
    {
        return 'adjustment_without_change';
    }
}
