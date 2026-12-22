<?php

namespace App\Modules\Replenishment\Exceptions;

use App\Core\Exceptions\DomainException;

/**
 * L'agent non è assegnato a un hub: non c'è una destinazione per la merce.
 */
class AgentWithoutWarehouseException extends DomainException
{
    public function errorCode(): string
    {
        return 'agent_without_warehouse';
    }
}
