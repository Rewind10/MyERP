<?php

namespace App\Modules\Identity\Contracts;

/**
 * Contratto pubblico del modulo Identity per la consultazione degli utenti
 * da parte degli altri moduli (ADR 0002).
 */
interface UserDirectory
{
    /**
     * Numero di utenti attivi assegnati a un magazzino.
     */
    public function countActiveInWarehouse(int $warehouseId): int;
}
