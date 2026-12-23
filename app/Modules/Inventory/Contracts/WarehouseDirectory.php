<?php

namespace App\Modules\Inventory\Contracts;

/**
 * Contratto pubblico del modulo Inventory per la consultazione dei magazzini.
 *
 * Gli altri moduli (es. Identity, che assegna gli utenti ai magazzini) leggono i
 * magazzini solo attraverso questo contratto, non con query dirette sulla tabella
 * o sul modello di Inventory (ADR 0002).
 */
interface WarehouseDirectory
{
    /**
     * Indica se il magazzino esiste ed è attivo.
     */
    public function isActive(int $warehouseId): bool;

    /**
     * Nomi dei magazzini indicati, per id. Una sola query per tutti gli id.
     *
     * @param  list<int>  $warehouseIds
     * @return array<int, string>
     */
    public function namesByIds(array $warehouseIds): array;

    /**
     * Id dei magazzini attivi, in ordine di codice.
     *
     * @return list<int>
     */
    public function activeIds(): array;
}
