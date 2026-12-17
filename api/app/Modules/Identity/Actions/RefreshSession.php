<?php

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Data\AuthTokens;
use App\Modules\Identity\Exceptions\InvalidRefreshTokenException;
use App\Modules\Identity\Services\TokenService;

/**
 * Caso d'uso: rinnovo della sessione tramite refresh token.
 *
 * Usato dal front-end prima della scadenza dell'access token e al
 * ricaricamento della pagina (l'access token sta solo in memoria).
 */
class RefreshSession
{
    /**
     * @param  TokenService  $tokens  rotazione dei token
     */
    public function __construct(private readonly TokenService $tokens) {}

    /**
     * @param  string|null  $plainRefreshToken  valore del cookie del refresh token
     *
     * @throws InvalidRefreshTokenException se il token non è valido
     */
    public function execute(?string $plainRefreshToken, ?string $ip, ?string $userAgent): AuthTokens
    {
        return $this->tokens->rotate($plainRefreshToken, $ip, $userAgent);
    }
}
