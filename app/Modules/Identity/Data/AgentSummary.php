<?php

namespace App\Modules\Identity\Data;

/**
 * Dati essenziali di un agent esposti agli altri moduli (contratto UserDirectory):
 * quanto serve per mostrarlo in un elenco senza dipendere dai modelli di Identity.
 */
final readonly class AgentSummary
{
    /**
     * @param  int  $id  id dell'utente
     * @param  string  $name  nome completo
     * @param  bool  $isActive  account attivo
     * @param  int|null  $warehouseId  magazzino dell'agent
     */
    public function __construct(
        public int $id,
        public string $name,
        public bool $isActive,
        public ?int $warehouseId,
    ) {}
}
