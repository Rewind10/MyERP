<?php

namespace App\Core\Database;

/**
 * Termini di ricerca per le condizioni LIKE.
 *
 * I caratteri jolly di LIKE (% e _) digitati dall'utente vengono resi letterali:
 * cercare "50%" trova "sconto 50%" e non tutto ciò che inizia con "50".
 */
final class Like
{
    /**
     * Termine per "contiene": %testo%.
     */
    public static function contains(mixed $value): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], (string) $value).'%';
    }
}
