<?php

namespace App\Modules\Replenishment\Contracts;

/**
 * Contratto pubblico del modulo Replenishment per gli altri moduli (ADR 0002):
 * Catalog mostra la merce "in arrivo" negli articoli assegnati agli agent.
 */
interface ReplenishmentDirectory
{
    /**
     * Quantità in arrivo (ordini inviati, accettati e spediti) con chiave
     * "agentId:articleId", come stringhe con tre decimali. Una sola query; le coppie
     * senza ordini in corso mancano dal risultato.
     *
     * @param  array<int, int>  $agentIds
     * @param  array<int, int>  $articleIds
     * @return array<string, string>
     */
    public function incomingQuantities(array $agentIds, array $articleIds): array;
}
