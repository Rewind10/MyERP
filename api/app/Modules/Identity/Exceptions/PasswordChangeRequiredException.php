<?php

namespace App\Modules\Identity\Exceptions;

use App\Core\Exceptions\DomainException;

/**
 * L'utente ha una password temporanea: prima di usare l'applicazione deve cambiarla.
 */
class PasswordChangeRequiredException extends DomainException
{
    public function errorCode(): string
    {
        return 'password_change_required';
    }

    public function status(): int
    {
        return 403;
    }
}
