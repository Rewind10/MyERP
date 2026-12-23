<?php

namespace App\Modules\Customers\Contracts;

use App\Modules\Customers\Data\CustomerSummary;

/**
 * Contratto pubblico del modulo Customers per gli altri moduli (ADR 0002):
 * gli ordini di prelievo verificano il cliente di destinazione e ne leggono l'indirizzo.
 */
interface CustomerDirectory
{
    /**
     * Indica se il cliente esiste, è attivo ed è associato all'agent.
     */
    public function isActiveCustomerOf(int $customerId, int $agentId): bool;

    /**
     * Id dei clienti attivi associati all'agent (es. per i dati di esempio).
     *
     * @return list<int>
     */
    public function activeIdsOf(int $agentId): array;

    /**
     * Dati essenziali dei clienti indicati, per id. Una sola query per tutti gli id.
     *
     * @param  array<int, int>  $customerIds
     * @return array<int, CustomerSummary>
     */
    public function summariesByIds(array $customerIds): array;
}
