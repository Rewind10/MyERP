<?php

namespace App\Modules\Identity\Contracts;

use App\Modules\Identity\Data\AgentSummary;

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

    /**
     * Indica se l'utente esiste, è attivo e ha il ruolo agent.
     */
    public function isActiveAgent(int $userId): bool;

    /**
     * Id degli agent attivi (es. per i dati di esempio).
     *
     * @return list<int>
     */
    public function activeAgentIds(): array;

    /**
     * Dati essenziali degli agent indicati, per id. Gli id che non sono agent vengono ignorati.
     * Una sola query per tutti gli id: pensato per gli elenchi.
     *
     * @param  array<int, int>  $userIds
     * @return array<int, AgentSummary>
     */
    public function agentsByIds(array $userIds): array;

    /**
     * Nomi completi degli utenti indicati, di qualunque ruolo, per id (es. autore di un
     * movimento di magazzino). Una sola query per tutti gli id.
     *
     * @param  array<int, int>  $userIds
     * @return array<int, string>
     */
    public function namesByIds(array $userIds): array;

    /**
     * Magazzino a cui è assegnato l'utente (agent o operator), null se nessuno.
     */
    public function warehouseOf(int $userId): ?int;
}
