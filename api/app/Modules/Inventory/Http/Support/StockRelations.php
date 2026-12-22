<?php

namespace App\Modules\Inventory\Http\Support;

use App\Modules\Catalog\Contracts\ArticleDirectory;
use App\Modules\Catalog\Data\ArticleSummary;
use App\Modules\Identity\Contracts\UserDirectory;

/**
 * Dati di altri moduli necessari alle risposte su giacenze e movimenti: articoli
 * (Catalog) e nomi di agent e utenti (Identity).
 *
 * Si leggono con UNA chiamata per contratto per tutte le righe di una pagina:
 * niente N+1 e nessun accesso alle tabelle di altri moduli.
 */
final readonly class StockRelations
{
    /**
     * @param  array<int, ArticleSummary>  $articles  articoli per id
     * @param  array<int, string>  $userNames  nomi di agent e utenti per id
     */
    private function __construct(
        private array $articles,
        private array $userNames,
    ) {}

    /**
     * Carica articoli e nomi indicati (gli id vuoti o ripetuti vengono ignorati).
     *
     * @param  array<int, int>  $articleIds
     * @param  array<int, int|null>  $userIds  agent e autori dei movimenti
     */
    public static function load(array $articleIds, array $userIds): self
    {
        return new self(
            app(ArticleDirectory::class)->summariesByIds($articleIds),
            app(UserDirectory::class)->namesByIds(array_values(array_filter($userIds, fn (?int $id) => $id !== null))),
        );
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

    /**
     * Utente come { id, name }, null se l'id è vuoto.
     *
     * @return array{id: int, name: string|null}|null
     */
    public function user(?int $userId): ?array
    {
        return $userId !== null ? ['id' => $userId, 'name' => $this->userNames[$userId] ?? null] : null;
    }
}
