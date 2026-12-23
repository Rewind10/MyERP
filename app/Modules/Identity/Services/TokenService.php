<?php

namespace App\Modules\Identity\Services;

use App\Core\Settings\Contracts\Settings;
use App\Modules\Identity\Data\AuthTokens;
use App\Modules\Identity\Exceptions\InvalidRefreshTokenException;
use App\Modules\Identity\Models\RefreshToken;
use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Emissione, rotazione e revoca dei token (ADR 0004).
 *
 * - Access token: token Sanctum con scadenza breve (impostazione auth.access_token_ttl_minutes).
 * - Refresh token: stringa casuale salvata solo come hash SHA-256, con durata
 *   auth.refresh_token_ttl_hours, ruotata a ogni utilizzo.
 * - Rilevamento riuso: un refresh token già revocato che viene ripresentato indica
 *   un possibile furto, quindi l'intera famiglia di token viene revocata.
 */
class TokenService
{
    /**
     * @param  Settings  $settings  impostazioni di sistema (durate dei token)
     */
    public function __construct(private readonly Settings $settings) {}

    /**
     * Emette una nuova coppia di token per un login.
     *
     * Crea una nuova famiglia di refresh token: tutti i rinnovi successivi
     * di questa sessione ne faranno parte.
     *
     * @param  string|null  $ip  indirizzo IP del client (audit)
     * @param  string|null  $userAgent  browser del client (audit)
     */
    public function issue(User $user, ?string $ip, ?string $userAgent): AuthTokens
    {
        return DB::transaction(
            fn () => $this->issuePair($user, (string) Str::uuid(), $ip, $userAgent)
        );
    }

    /**
     * Rinnova la sessione a partire da un refresh token.
     *
     * Tutto avviene in transazione con lock sulla riga del token: due richieste
     * di refresh simultanee con lo stesso token non possono entrambe riuscire
     * (la seconda trova il token già revocato e attiva il rilevamento riuso).
     *
     * @param  string|null  $plainToken  refresh token in chiaro letto dal cookie
     *
     * @throws InvalidRefreshTokenException se il token è assente, sconosciuto, scaduto o revocato
     */
    public function rotate(?string $plainToken, ?string $ip, ?string $userAgent): AuthTokens
    {
        if ($plainToken === null || $plainToken === '') {
            throw new InvalidRefreshTokenException;
        }

        // La transazione restituisce null quando il token non è utilizzabile.
        // L'eccezione viene sollevata DOPO il commit: in questo modo la revoca della
        // famiglia (in caso di riuso) resta salvata e non viene annullata dal rollback.
        $tokens = DB::transaction(function () use ($plainToken, $ip, $userAgent): ?AuthTokens {
            $current = RefreshToken::query()
                ->with('user')
                ->where('token_hash', $this->hash($plainToken))
                ->lockForUpdate()
                ->first();

            if ($current === null || $current->isExpired()) {
                return null;
            }

            // Riuso di un token già ruotato (possibile furto) oppure utente disattivato:
            // si revoca l'intera famiglia e la sessione termina.
            if ($current->isRevoked() || ! $current->user->is_active) {
                $this->revokeFamily($current->family_id);

                return null;
            }

            return $this->issuePair($current->user, $current->family_id, $ip, $userAgent, $current);
        });

        return $tokens ?? throw new InvalidRefreshTokenException;
    }

    /**
     * Revoca tutti i refresh token attivi di una famiglia (logout o furto rilevato).
     */
    public function revokeFamily(string $familyId): void
    {
        RefreshToken::query()
            ->activeInFamily($familyId)
            ->update(['revoked_at' => now()]);
    }

    /**
     * Chiude tutte le sessioni di un utente: elimina gli access token e revoca
     * tutti i refresh token attivi (disattivazione o nuova password temporanea).
     */
    public function revokeAllForUser(User $user): void
    {
        $user->tokens()->delete();
        $user->refreshTokens()->whereNull('revoked_at')->update(['revoked_at' => now()]);
    }

    /**
     * Revoca la famiglia a cui appartiene un refresh token in chiaro, se esiste.
     *
     * Usato al logout: un cookie assente o non valido non è un errore.
     */
    public function revokeByPlainToken(?string $plainToken): void
    {
        if ($plainToken === null || $plainToken === '') {
            return;
        }

        $familyId = RefreshToken::query()
            ->where('token_hash', $this->hash($plainToken))
            ->value('family_id');

        if (is_string($familyId)) {
            $this->revokeFamily($familyId);
        }
    }

    /**
     * Crea access token e refresh token; se indicato, revoca il refresh token
     * precedente collegandolo al nuovo (rotazione).
     */
    private function issuePair(
        User $user,
        string $familyId,
        ?string $ip,
        ?string $userAgent,
        ?RefreshToken $previous = null,
    ): AuthTokens {
        $accessExpiresAt = now()->addMinutes($this->settings->int('auth.access_token_ttl_minutes'));
        $refreshExpiresAt = now()->addHours($this->settings->int('auth.refresh_token_ttl_hours'));

        // Access token Sanctum: Sanctum stesso lo rifiuta dopo expires_at.
        $accessToken = $user->createToken('access', ['*'], $accessExpiresAt)->plainTextToken;

        // Refresh token: 64 caratteri casuali generati con un generatore crittograficamente sicuro.
        $plainRefresh = Str::random(64);

        $refresh = RefreshToken::query()->create([
            'user_id' => $user->id,
            'family_id' => $familyId,
            'token_hash' => $this->hash($plainRefresh),
            'expires_at' => $refreshExpiresAt,
            'ip_address' => $ip,
            'user_agent' => $userAgent !== null ? Str::limit($userAgent, 250, '') : null,
        ]);

        $previous?->update(['revoked_at' => now(), 'replaced_by_id' => $refresh->id]);

        return new AuthTokens($user, $accessToken, $accessExpiresAt, $plainRefresh, $refreshExpiresAt);
    }

    /**
     * Hash SHA-256 del token: in tabella non si salva mai il valore in chiaro.
     *
     * SHA-256 (e non bcrypt) perché il token è già casuale e lungo: non è
     * indovinabile per forza bruta e la ricerca per hash deve essere immediata.
     */
    private function hash(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }
}
