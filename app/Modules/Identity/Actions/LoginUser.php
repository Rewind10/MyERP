<?php

namespace App\Modules\Identity\Actions;

use App\Core\Settings\Contracts\Settings;
use App\Modules\Identity\Data\AuthTokens;
use App\Modules\Identity\Exceptions\AccountDisabledException;
use App\Modules\Identity\Exceptions\InvalidCredentialsException;
use App\Modules\Identity\Exceptions\LoginLockedException;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\TokenService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Caso d'uso: login con email e password.
 *
 * Passi:
 * 1. verifica che email + IP non siano bloccati per troppi tentativi falliti;
 * 2. verifica delle credenziali (in tempo costante, anche se l'email non esiste);
 * 3. verifica che l'utente sia attivo;
 * 4. emissione della coppia di token.
 *
 * Il conteggio dei tentativi riguarda solo i login falliti e si azzera
 * al primo login riuscito (ADR 0004, impostazioni auth.max_login_attempts
 * e auth.login_lockout_minutes).
 */
class LoginUser
{
    /**
     * @param  TokenService  $tokens  emissione dei token
     * @param  Settings  $settings  soglie del blocco dei tentativi
     */
    public function __construct(
        private readonly TokenService $tokens,
        private readonly Settings $settings,
    ) {}

    /**
     * Esegue il login.
     *
     * @param  string|null  $ip  IP del client: parte della chiave del blocco e audit
     * @param  string|null  $userAgent  browser del client (audit)
     *
     * @throws LoginLockedException se email + IP hanno superato i tentativi consentiti
     * @throws InvalidCredentialsException se email o password sono errate
     * @throws AccountDisabledException se l'utente è disattivato
     */
    public function execute(string $email, string $password, ?string $ip, ?string $userAgent): AuthTokens
    {
        $throttleKey = $this->throttleKey($email, $ip);
        $maxAttempts = $this->settings->int('auth.max_login_attempts');

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            throw new LoginLockedException(RateLimiter::availableIn($throttleKey));
        }

        $user = User::query()->where('email', Str::lower($email))->first();

        // Se l'utente non esiste si confronta comunque la password con un hash fittizio:
        // il tempo di risposta resta uguale e non rivela quali email sono registrate.
        $passwordOk = Hash::check($password, $user->password ?? $this->dummyHash());

        if ($user === null || ! $passwordOk) {
            RateLimiter::hit($throttleKey, $this->settings->int('auth.login_lockout_minutes') * 60);

            throw new InvalidCredentialsException;
        }

        if (! $user->is_active) {
            throw new AccountDisabledException;
        }

        RateLimiter::clear($throttleKey);

        return $this->tokens->issue($user, $ip, $userAgent);
    }

    /**
     * Chiave del contatore dei tentativi: email + IP.
     *
     * Solo IP penalizzerebbe utenti dietro la stessa rete; solo email permetterebbe
     * a chiunque di bloccare un account da qualsiasi IP.
     */
    private function throttleKey(string $email, ?string $ip): string
    {
        return 'login:'.Str::lower($email).'|'.$ip;
    }

    /**
     * Hash bcrypt valido di una stringa casuale non conosciuta, usato quando l'utente
     * non esiste: nessuna password può corrispondere, ma la verifica richiede lo
     * stesso tempo di una verifica reale.
     */
    private function dummyHash(): string
    {
        return '$2y$12$MRpc/k7MW8re.00Q23.gG.mGpFQYLY.uOBqpweGJmFmv2wXPSTLRa';
    }
}
