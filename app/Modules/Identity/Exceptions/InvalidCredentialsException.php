<?php

namespace App\Modules\Identity\Exceptions;

use App\Core\Exceptions\DomainException;

/**
 * Email o password errate.
 *
 * Il messaggio è volutamente generico: non indica se l'email esiste,
 * per non permettere di scoprire gli account registrati (user enumeration).
 */
class InvalidCredentialsException extends DomainException
{
    public function errorCode(): string
    {
        return 'invalid_credentials';
    }

    public function status(): int
    {
        return 401;
    }
}
