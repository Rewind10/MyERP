<?php

namespace App\Core\Orders\Http;

use App\Modules\Catalog\Contracts\ArticleDirectory;
use App\Modules\Catalog\Data\ArticleSummary;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Inventory\Contracts\WarehouseDirectory;

/**
 * Dati di altri moduli necessari alle risposte sugli ordini (di ogni tipo): nomi di agent
 * e utenti (Identity), nomi degli hub (Inventory) e articoli (Catalog), letti con i loro
 * contratti pubblici.
 *
 * Si leggono con UNA chiamata per contratto per tutti gli ordini di una pagina o per
 * tutte le righe di un ordine: niente N+1 e nessun accesso alle tabelle di altri moduli.
 */
final readonly class OrderRelations
{
    /**
     * @param  array<int, string>  $userNames  nomi per id dell'utente
     * @param  array<int, string>  $warehouseNames  nomi per id dell'hub
     * @param  array<int, ArticleSummary>  $articles  articoli per id
     */
    private function __construct(
        private array $userNames,
        private array $warehouseNames,
        private array $articles,
    ) {}

    /**
     * Carica i dati indicati (gli id vuoti o ripetuti vengono ignorati).
     *
     * @param  array<int, int|null>  $userIds
     * @param  array<int, int>  $warehouseIds
     * @param  array<int, int>  $articleIds
     */
    public static function load(array $userIds, array $warehouseIds, array $articleIds = []): self
    {
        return new self(
            app(UserDirectory::class)->namesByIds(array_values(array_filter($userIds, fn (?int $id) => $id !== null))),
            app(WarehouseDirectory::class)->namesByIds(array_values(array_unique($warehouseIds))),
            app(ArticleDirectory::class)->summariesByIds($articleIds),
        );
    }

    /**
     * Utente come { id, name }, null se l'id è vuoto.
     *
     * @return array{id: int, name: string|null}|null
     */
    public function user(?int $userId): ?array
    {
        return $userId !== null ? ['id' => $userId, 'name' => $this->userNames[$userId] ?? null] : null;
    }

    /**
     * Hub come { id, name }.
     *
     * @return array{id: int, name: string|null}
     */
    public function warehouse(int $warehouseId): array
    {
        return ['id' => $warehouseId, 'name' => $this->warehouseNames[$warehouseId] ?? null];
    }

    /**
     * Articolo in forma di risposta, null se non trovato.
     *
     * @return array<string, mixed>|null
     */
    public function article(int $articleId): ?array
    {
        return ($this->articles[$articleId] ?? null)?->toArray();
    }
}
