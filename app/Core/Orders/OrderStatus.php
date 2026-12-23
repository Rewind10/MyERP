<?php

namespace App\Core\Orders;

/**
 * Stato di un ordine (ADR 0007), implementato dagli enum degli stati di ogni tipo di
 * ordine (rifornimento, prelievo). Ogni enum dichiara i passaggi consentiti; le parti
 * comuni del flusso (OrderWorkflow) lavorano solo con questa interfaccia. Gli enum che la
 * implementano sono enum con valore stringa (BackedEnum).
 */
interface OrderStatus
{
    /**
     * Indica se il passaggio a `$next` è consentito dallo stato attuale.
     */
    public function canTransitionTo(OrderStatus $next): bool;

    /**
     * Colonna con la data del passaggio a questo stato (null per la bozza).
     */
    public function timestampColumn(): ?string;

    /**
     * Indica se lo stato è la bozza (modificabile ed eliminabile dall'agent).
     */
    public function isDraft(): bool;
}
