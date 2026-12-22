<?php

namespace App\Modules\Inventory\Database\Seeders;

use App\Core\Support\Quantity;
use App\Modules\Catalog\Contracts\ArticleDirectory;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Services\StockService;
use Illuminate\Database\Seeder;

/**
 * Giacenze iniziali di esempio, registrate come movimenti di "carico iniziale"
 * tramite StockService (le giacenze non si scrivono mai direttamente).
 *
 * - Sede: una giacenza per ogni articolo attivo; i primi due articoli restano a zero,
 *   per mostrare anche il caso "esaurito".
 * - Hub: per circa due terzi degli articoli assegnati a ogni agent, una giacenza tra il
 *   10% e il 70% del massimo, nei decimali dell'unità di misura.
 *
 * Articoli, assegnazioni e agent si leggono con i contratti di Catalog e Identity.
 * Va eseguito dopo CatalogSeeder; non fa nulla se esistono già movimenti.
 */
class StockSeeder extends Seeder
{
    /** Articoli della sede lasciati a zero (i primi per codice). */
    private const OUT_OF_STOCK = 2;

    /**
     * Esegue il seeder.
     */
    public function run(StockService $stock, ArticleDirectory $articles, UserDirectory $users): void
    {
        if (StockMovement::query()->exists()) {
            return;
        }

        $activeIds = $articles->activeIds();
        $summaries = $articles->summariesByIds($activeIds);

        foreach ($activeIds as $index => $articleId) {
            $quantity = $index < self::OUT_OF_STOCK ? 0 : $this->randomQuantity($summaries[$articleId]->decimals);
            $stock->addInitialStock($articleId, null, null, Quantity::fromThousandths($quantity));
        }

        foreach ($users->agentsByIds($users->activeAgentIds()) as $agent) {
            if ($agent->warehouseId === null) {
                continue;
            }

            $assigned = $articles->assignedTo($agent->id);
            $assignedSummaries = $articles->summariesByIds(array_keys($assigned));
            foreach ($assigned as $articleId => $maxStock) {
                if (random_int(1, 3) === 1 || ! isset($assignedSummaries[$articleId])) {
                    continue;
                }

                $quantity = $this->share(Quantity::toThousandths($maxStock), $assignedSummaries[$articleId]->decimals);
                $stock->addInitialStock($articleId, $agent->warehouseId, $agent->id, Quantity::fromThousandths($quantity));
            }
        }
    }

    /**
     * Giacenza della sede in millesimi: multipli di 10 tra 50 e 600 per le unità intere,
     * da 50 a 800 con un decimale per peso, volume e lunghezza.
     */
    private function randomQuantity(int $decimals): int
    {
        return $decimals > 0
            ? random_int(500, 8000) * 100
            : random_int(5, 60) * 10 * 1000;
    }

    /**
     * Quota tra il 10% e il 70% del massimo, arrotondata ai decimali ammessi
     * (al pezzo intero per le unità senza decimali), almeno un'unità minima.
     */
    private function share(int $maxThousandths, int $decimals): int
    {
        $step = 10 ** (Quantity::SCALE - min($decimals, Quantity::SCALE));
        $quantity = intdiv($maxThousandths * random_int(10, 70), 100);

        return max($step, intdiv($quantity, $step) * $step);
    }
}
