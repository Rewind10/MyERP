<?php

namespace App\Modules\Identity\Exceptions;

use App\Core\Exceptions\DomainException;

/**
 * Accesso demo non disponibile: modalità demo spenta, ruolo non ammesso o account
 * non presente. Risponde 404, come una risorsa che non esiste.
 */
class DemoAccountUnavailableException extends DomainException
{
    public function errorCode(): string
    {
        return 'demo_unavailable';
    }

    public function status(): int
    {
        return 404;
    }
}
