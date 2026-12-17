<?php

namespace App\Core\Settings\Exceptions;

use InvalidArgumentException;

/**
 * Sollevata quando il valore di un'impostazione non rispetta il tipo
 * o l'intervallo (min/max) dichiarati in config/myerp.php.
 */
class InvalidSettingValueException extends InvalidArgumentException
{
    /**
     * @param  string  $key  chiave dell'impostazione
     * @param  string  $reason  motivo del rifiuto
     */
    public function __construct(string $key, string $reason)
    {
        parent::__construct("Valore non valido per {$key}: {$reason}");
    }
}
