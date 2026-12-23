<?php

namespace App\Modules\Identity\Exceptions;

use App\Core\Exceptions\DomainException;

/**
 * Tentativo di modificare un account demo (password, stato o dati) con la modalità demo attiva.
 */
class DemoAccountLockedException extends DomainException
{
    public function errorCode(): string
    {
        return 'demo_account_locked';
    }

    public function status(): int
    {
        return 403;
    }
}
