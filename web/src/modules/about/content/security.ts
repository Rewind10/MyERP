import { snippet } from './types'

/**
 * Esempi di codice della sezione Sicurezza (estratti dal codice reale, ridotti).
 * Le descrizioni accanto ai percorsi sono in about.code.*.
 */

export const tokenRotation = [
  snippet(
    'app/Modules/Identity/Services/TokenService.php',
    'about.code.rotation',
    `
public function rotate(?string $plainToken, ?string $ip, ?string $userAgent): AuthTokens
{
    // La transazione restituisce null quando il token non è utilizzabile; l'eccezione viene
    // sollevata DOPO il commit, così la revoca della famiglia (riuso) resta salvata.
    $tokens = DB::transaction(function () use ($plainToken, $ip, $userAgent): ?AuthTokens {
        $current = RefreshToken::query()
            ->with('user')
            ->where('token_hash', $this->hash($plainToken))   // impronta SHA-256
            ->lockForUpdate()
            ->first();

        if ($current === null || $current->isExpired()) {
            return null;
        }

        // Riuso di un token già ruotato (possibile furto) oppure utente disattivato
        if ($current->isRevoked() || ! $current->user->is_active) {
            $this->revokeFamily($current->family_id);

            return null;
        }

        // nuova coppia di token; il refresh token usato viene revocato e collegato al nuovo
        return $this->issuePair($current->user, $current->family_id, $ip, $userAgent, $current);
    });

    return $tokens ?? throw new InvalidRefreshTokenException;
}`,
  ),
]

export const gates = [
  snippet(
    'app/Modules/Identity/IdentityServiceProvider.php',
    'about.code.gates',
    `
Gate::define('view-replenishment', fn (User $user) => $user->hasRole(UserRole::Admin)
    || $user->hasRole(UserRole::Agent)
    || $user->hasRole(UserRole::Operator));
Gate::define('create-replenishment', fn (User $user) => $user->hasRole(UserRole::Agent));
Gate::define('manage-replenishment', fn (User $user) => $user->hasRole(UserRole::Admin));
Gate::define('receive-replenishment', fn (User $user) => $user->hasRole(UserRole::Operator));`,
  ),
]
