<?php

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Data\AuthTokens;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Risposta di login e refresh.
 *
 * Contiene l'access token e la sua durata, usata dal front-end per pianificare
 * il rinnovo. Il refresh token NON compare nel corpo della risposta: viaggia
 * solo nel cookie httpOnly.
 *
 * @property AuthTokens $resource
 */
class AuthTokenResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'access_token' => $this->resource->accessToken,
            'token_type' => 'Bearer',
            // Secondi di validità residua: il client non dipende dal proprio orologio.
            'expires_in' => (int) round(now()->diffInSeconds($this->resource->accessTokenExpiresAt)),
            'user' => new UserResource($this->resource->user),
        ];
    }
}
