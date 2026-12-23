<?php

namespace App\Modules\Inventory\Contracts;

use App\Modules\Inventory\Data\StockLevelSummary;
use Illuminate\Database\Query\Builder;

/**
 * Contratto pubblico del modulo Inventory per la consultazione delle giacenze
 * da parte degli altri moduli (ADR 0002): Catalog le mostra negli articoli e negli
 * articoli assegnati, gli ordini (passi 5 e 6) ne leggeranno il disponibile.
 *
 * Le ubicazioni senza riga di giacenza valgono zero.
 */
interface StockDirectory
{
    /**
     * Giacenze della sede per gli articoli indicati, per id dell'articolo.
     * Una sola query; gli articoli senza giacenza hanno StockLevelSummary::empty().
     *
     * @param  array<int, int>  $articleIds
     * @return array<int, StockLevelSummary>
     */
    public function headquartersLevels(array $articleIds): array;

    /**
     * Giacenze degli agent per gli articoli indicati, con chiave "agentId:articleId".
     * Una sola query; le coppie senza giacenza mancano dal risultato.
     *
     * @param  array<int, int>  $agentIds
     * @param  array<int, int>  $articleIds
     * @return array<string, StockLevelSummary>
     */
    public function agentLevels(array $agentIds, array $articleIds): array;

    /**
     * Disponibile della sede per un articolo, con tre decimali
     * (per il limite degli ordini di rifornimento, passo 5).
     */
    public function availableAtHeadquarters(int $articleId): string;

    /**
     * Indica se l'articolo ha almeno un movimento di magazzino
     * (es. per bloccare il cambio dell'unità di misura).
     */
    public function hasMovements(int $articleId): bool;

    /**
     * Sottoquery correlata con il disponibile dell'agent per l'articolo, indicati dalle
     * colonne del chiamante (es. "article_assignments.agent_id"), da usare per filtrare
     * o ordinare. Restituisce NULL se manca la riga di giacenza.
     */
    public function agentAvailableQuery(string $agentColumn, string $articleColumn): Builder;
}
