<?php

namespace App\Core\Orders\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Base degli eventi di dominio degli ordini (ADR 0008), di ogni tipo.
 *
 * Gli eventi partono solo dopo il commit della transazione: un passaggio annullato non
 * genera effetti. Portano solo gli id, così un ascoltatore in coda legge sempre lo stato
 * aggiornato. Gli ascoltatori (notifiche) arriveranno con il passo 7.
 */
abstract class OrderEvent implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /**
     * @param  int  $orderId  ordine
     * @param  int|null  $userId  utente che ha eseguito il passaggio
     */
    public function __construct(
        public readonly int $orderId,
        public readonly ?int $userId,
    ) {}
}
