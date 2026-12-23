<?php

namespace App\Modules\Inventory\Exceptions;

use App\Core\Exceptions\DomainException;

/**
 * Il magazzino ha ancora utenti attivi assegnati: non può essere disattivato.
 */
class WarehouseInUseException extends DomainException
{
    /**
     * @param  int  $activeUsers  utenti attivi assegnati al magazzino
     */
    public function __construct(private readonly int $activeUsers)
    {
        parent::__construct();
    }

    public function errorCode(): string
    {
        return 'warehouse_in_use';
    }

    public function userMessage(): string
    {
        return __('errors.warehouse_in_use', ['count' => $this->activeUsers]);
    }

    /**
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return ['active_users' => $this->activeUsers];
    }
}
