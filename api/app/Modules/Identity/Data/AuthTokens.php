<?php

namespace App\Modules\Identity\Data;

use App\Modules\Identity\Models\User;
use Illuminate\Support\Carbon;

/**
 * Risultato di un login o di un rinnovo della sessione.
 *
 * Contiene la coppia di token appena emessa. Il refresh token in chiaro
 * esiste solo in questo oggetto: viene inviato al client nel cookie
 * e non è salvato da nessuna parte.
 */
final readonly class AuthTokens
{
    /**
     * @param  User  $user  utente autenticato
     * @param  string  $accessToken  access token Sanctum, da inviare come Bearer
     * @param  Carbon  $accessTokenExpiresAt  scadenza dell'access token
     * @param  string  $refreshToken  refresh token in chiaro (solo per il cookie)
     * @param  Carbon  $refreshTokenExpiresAt  scadenza del refresh token
     */
    public function __construct(
        public User $user,
        public string $accessToken,
        public Carbon $accessTokenExpiresAt,
        public string $refreshToken,
        public Carbon $refreshTokenExpiresAt,
    ) {}
}
