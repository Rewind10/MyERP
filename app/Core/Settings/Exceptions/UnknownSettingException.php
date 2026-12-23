<?php

namespace App\Core\Settings\Exceptions;

use InvalidArgumentException;

/**
 * Sollevata quando si richiede un'impostazione non definita in config/myerp.php.
 *
 * Indica un errore di programmazione (chiave scritta male o non dichiarata),
 * non un errore dell'utente.
 */
class UnknownSettingException extends InvalidArgumentException
{
    /**
     * @param  string  $key  chiave richiesta
     */
    public function __construct(string $key)
    {
        parent::__construct("Impostazione non definita: {$key}");
    }
}
