<?php

namespace App\Modules\Identity\Support;

use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Costruisce il cookie che trasporta il refresh token (ADR 0004).
 *
 * Attributi:
 * - HttpOnly: non leggibile da JavaScript (protezione dal furto tramite XSS);
 * - SameSite=Strict: non inviato da richieste provenienti da altri siti (protezione CSRF);
 * - Path=/api/v1/auth: inviato solo agli endpoint di autenticazione;
 * - Secure: solo su HTTPS, attivato da .env in produzione.
 *
 * Il cookie non è cifrato da Laravel (il middleware EncryptCookies appartiene
 * solo al gruppo "web"): contiene un valore casuale che il server conosce solo
 * come hash, quindi la cifratura non aggiungerebbe protezione.
 */
class RefreshTokenCookie
{
    /**
     * Cookie con il nuovo refresh token, valido fino alla sua scadenza.
     */
    public static function make(string $plainToken, Carbon $expiresAt): Cookie
    {
        return Cookie::create(
            name: self::name(),
            value: $plainToken,
            expire: $expiresAt,
            path: (string) config('myerp.refresh_cookie.path'),
            domain: config('myerp.refresh_cookie.domain'),
            secure: (bool) config('myerp.refresh_cookie.secure'),
            httpOnly: true,
            raw: false,
            sameSite: Cookie::SAMESITE_STRICT,
        );
    }

    /**
     * Cookie già scaduto: indica al browser di eliminarlo (logout o sessione non valida).
     */
    public static function forget(): Cookie
    {
        return self::make('', Carbon::createFromTimestamp(1));
    }

    /**
     * Nome del cookie.
     */
    public static function name(): string
    {
        return (string) config('myerp.refresh_cookie.name');
    }
}
