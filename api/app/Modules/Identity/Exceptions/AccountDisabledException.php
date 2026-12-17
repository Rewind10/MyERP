<?php

namespace App\Modules\Identity\Exceptions;

use App\Core\Exceptions\DomainException;

/**
 * Credenziali corrette ma utente disattivato.
 *
 * Viene sollevata solo dopo la verifica della password, quindi non rivela
 * informazioni a chi non conosce le credenziali.
 */
class AccountDisabledException extends DomainException
{
    public function errorCode(): string
    {
        return 'account_disabled';
    }

    public function status(): int
    {
        return 403;
    }
}
