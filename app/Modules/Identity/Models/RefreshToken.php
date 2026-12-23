<?php

namespace App\Modules\Identity\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Refresh token emesso a un utente (ADR 0004).
 *
 * Il token in chiaro non viene mai salvato: in tabella c'è solo il suo hash
 * SHA-256, come per una password. Tutti i token nati dallo stesso login
 * condividono il family_id: a ogni rinnovo il token usato viene revocato
 * (revoked_at) e collegato al suo sostituto (replaced_by_id).
 *
 * @property int $id
 * @property int $user_id
 * @property string $family_id
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property Carbon|null $revoked_at
 * @property int|null $replaced_by_id
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property-read User $user
 */
#[Fillable(['user_id', 'family_id', 'token_hash', 'expires_at', 'revoked_at', 'replaced_by_id', 'ip_address', 'user_agent'])]
class RefreshToken extends Model
{
    /**
     * Conversione dei campi data.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * Utente proprietario del token.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Indica se il token è stato revocato (ruotato, logout o famiglia compromessa).
     */
    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    /**
     * Indica se il token è scaduto.
     */
    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * Filtra i token di una famiglia non ancora revocati.
     *
     * @param  Builder<RefreshToken>  $query
     * @return Builder<RefreshToken>
     */
    public function scopeActiveInFamily(Builder $query, string $familyId): Builder
    {
        return $query->where('family_id', $familyId)->whereNull('revoked_at');
    }
}
