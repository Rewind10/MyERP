<?php

namespace App\Modules\Catalog\Contracts;

use App\Modules\Catalog\Data\ArticleSummary;
use Illuminate\Database\Query\Builder;

/**
 * Contratto pubblico del modulo Catalog per la consultazione degli articoli
 * da parte degli altri moduli (ADR 0002), in particolare Inventory per le giacenze.
 *
 * Ricerca e ordinamento per articolo si ottengono come sottoquery da inserire nella
 * query del chiamante (whereIn, orderBy): la conoscenza della tabella articles resta
 * qui e non serve caricare in memoria elenchi di id.
 */
interface ArticleDirectory
{
    /**
     * Dati essenziali degli articoli indicati, per id. Una sola query per tutti gli id.
     *
     * @param  array<int, int>  $articleIds
     * @return array<int, ArticleSummary>
     */
    public function summariesByIds(array $articleIds): array;

    /**
     * Dati essenziali di un articolo, null se non esiste.
     */
    public function find(int $articleId): ?ArticleSummary;

    /**
     * Id degli articoli attivi, in ordine di codice (es. per i dati di esempio).
     *
     * @return list<int>
     */
    public function activeIds(): array;

    /**
     * Articoli assegnati a un agent con la giacenza massima (es. per i dati di esempio).
     *
     * @return array<int, string> giacenza massima per id dell'articolo
     */
    public function assignedTo(int $agentId): array;

    /**
     * Sottoquery con gli id degli articoli il cui codice, nome o codice a barre contiene
     * il termine, da usare con whereIn sulla colonna dell'articolo.
     */
    public function searchQuery(string $term): Builder;

    /**
     * Sottoquery correlata con il codice dell'articolo indicato da `$articleColumn`
     * (es. "stock_levels.article_id"), da usare con orderBy per ordinare per articolo.
     */
    public function skuQuery(string $articleColumn): Builder;
}
