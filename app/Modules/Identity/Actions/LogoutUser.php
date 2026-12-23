<?php

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\TokenService;

/**
 * Caso d'uso: logout.
 *
 * Revoca l'access token usato nella richiesta e l'intera famiglia di refresh
 * token della sessione: dopo il logout nessuno dei due token è più utilizzabile.
 */
class LogoutUser
{
    /**
     * @param  TokenService  $tokens  revoca dei refresh token
     */
    public function __construct(private readonly TokenService $tokens) {}

    /**
     * @param  User  $user  utente autenticato
     * @param  string|null  $plainRefreshToken  valore del cookie del refresh token, se presente
     */
    public function execute(User $user, ?string $plainRefreshToken): void
    {
        // La rotta di logout richiede un access token (auth:sanctum),
        // quindi il token corrente è sempre presente.
        $user->currentAccessToken()->delete();

        $this->tokens->revokeByPlainToken($plainRefreshToken);
    }
}
