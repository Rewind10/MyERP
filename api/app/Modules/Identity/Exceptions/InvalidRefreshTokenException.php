<?php

namespace App\Modules\Identity\Exceptions;

use App\Core\Exceptions\DomainException;

/**
 * Refresh token assente, sconosciuto, scaduto o revocato: serve un nuovo login.
 */
class InvalidRefreshTokenException extends DomainException
{
    public function errorCode(): string
    {
        return 'invalid_refresh_token';
    }

    public function status(): int
    {
        return 401;
    }
}
