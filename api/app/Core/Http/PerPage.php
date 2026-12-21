<?php

namespace App\Core\Http;

use Illuminate\Http\Request;

/**
 * Numero di elementi per pagina richiesto da un elenco (?per_page=), limitato
 * all'intervallo consentito in config/myerp.php (ADR 0015).
 */
final class PerPage
{
    /**
     * Valore da usare per la paginazione della richiesta.
     */
    public static function from(Request $request): int
    {
        $default = (int) config('myerp.pagination.default_per_page', 25);
        $max = (int) config('myerp.pagination.max_per_page', 100);

        return max(1, min($max, $request->integer('per_page', $default)));
    }
}
