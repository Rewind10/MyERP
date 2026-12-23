<?php

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Data\AuthTokens;
use App\Modules\Identity\Enums\UserRole;
use App\Modules\Identity\Exceptions\AccountDisabledException;
use App\Modules\Identity\Exceptions\DemoAccountUnavailableException;
use App\Modules\Identity\Services\DemoAccounts;
use App\Modules\Identity\Services\TokenService;

/**
 * Caso d'uso: accesso con l'account demo di un ruolo ("Accedi come…"), senza password.
 *
 * Disponibile solo con la modalità demo attiva e per i ruoli configurati (DemoAccounts).
 * La sessione è identica a quella di un login normale: access token e refresh token.
 * Il numero di accessi per IP è limitato dalla rotta (myerp.demo.throttle_per_minute).
 */
class DemoLogin
{
    public function __construct(
        private readonly DemoAccounts $accounts,
        private readonly TokenService $tokens,
    ) {}

    /**
     * @throws DemoAccountUnavailableException se la modalità demo è spenta o il ruolo non è ammesso
     * @throws AccountDisabledException se l'account demo è disattivato
     */
    public function execute(UserRole $role, ?string $ip, ?string $userAgent): AuthTokens
    {
        $user = $this->accounts->userFor($role) ?? throw new DemoAccountUnavailableException;

        if (! $user->is_active) {
            throw new AccountDisabledException;
        }

        return $this->tokens->issue($user, $ip, $userAgent);
    }
}
