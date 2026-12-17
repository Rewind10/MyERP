<?php

namespace App\Modules\Identity\Exceptions;

use App\Core\Exceptions\DomainException;

/**
 * Troppi tentativi di login falliti: accesso temporaneamente bloccato.
 */
class LoginLockedException extends DomainException
{
    /**
     * @param  int  $retryAfterSeconds  secondi mancanti alla fine del blocco
     */
    public function __construct(private readonly int $retryAfterSeconds)
    {
        parent::__construct();
    }

    public function errorCode(): string
    {
        return 'login_locked';
    }

    public function status(): int
    {
        return 429;
    }

    /**
     * Messaggio con i minuti di attesa (arrotondati per eccesso).
     */
    public function userMessage(): string
    {
        return __('errors.login_locked', ['minutes' => (int) ceil($this->retryAfterSeconds / 60)]);
    }

    /**
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return ['retry_after_seconds' => $this->retryAfterSeconds];
    }
}
