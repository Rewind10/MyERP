<?php

namespace App\Modules\Inventory\Contracts;

use App\Modules\Inventory\Exceptions\InsufficientStockException;

/**
 * Contratto pubblico del modulo Inventory per le variazioni di giacenza richieste da altri
 * moduli (ADR 0002, 0006): gli ordini non scrivono mai le giacenze, chiedono a Inventory.
 *
 * Ogni operazione avviene in transazione (si unisce a quella del chiamante, se c'è), con
 * le righe di giacenza bloccate in ordine di id, e registra un movimento per articolo con
 * il riferimento al documento che l'ha causata (es. "replenishment_order" e il suo id).
 *
 * Le quantità sono stringhe con al più tre decimali, per id dell'articolo.
 */
interface StockLedger
{
    /**
     * Impegna in sede le quantità indicate (impegnato +).
     *
     * @param  array<int, string>  $quantities
     *
     * @throws InsufficientStockException se il disponibile della sede non basta
     */
    public function reserveAtHeadquarters(array $quantities, string $referenceType, int $referenceId, ?int $userId): void;

    /**
     * Fa uscire dalla sede le quantità già impegnate (giacenza − e impegnato −).
     *
     * @param  array<int, string>  $quantities
     *
     * @throws InsufficientStockException se l'impegnato della sede non copre le quantità
     */
    public function shipFromHeadquarters(array $quantities, string $referenceType, int $referenceId, ?int $userId): void;

    /**
     * Carica le quantità nella giacenza di un agent nel suo hub (giacenza +).
     *
     * @param  array<int, string>  $quantities
     */
    public function receiveAtHub(int $warehouseId, int $agentId, array $quantities, string $referenceType, int $referenceId, ?int $userId): void;

    /**
     * Impegna le quantità nella giacenza di un agent nel suo hub (impegnato +).
     *
     * @param  array<int, string>  $quantities
     *
     * @throws InsufficientStockException se il disponibile dell'agent non basta
     */
    public function reserveAtHub(int $warehouseId, int $agentId, array $quantities, string $referenceType, int $referenceId, ?int $userId): void;

    /**
     * Libera le quantità impegnate nella giacenza di un agent (impegnato −).
     *
     * @param  array<int, string>  $quantities
     *
     * @throws InsufficientStockException se l'impegnato non copre le quantità
     */
    public function releaseAtHub(int $warehouseId, int $agentId, array $quantities, string $referenceType, int $referenceId, ?int $userId): void;

    /**
     * Fa uscire dall'hub le quantità già impegnate di un agent (giacenza − e impegnato −).
     *
     * @param  array<int, string>  $quantities
     *
     * @throws InsufficientStockException se l'impegnato non copre le quantità
     */
    public function shipFromHub(int $warehouseId, int $agentId, array $quantities, string $referenceType, int $referenceId, ?int $userId): void;
}
