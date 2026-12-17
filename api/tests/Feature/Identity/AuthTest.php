<?php

use App\Modules\Identity\Models\RefreshToken;
use App\Modules\Identity\Models\User;
use Illuminate\Testing\TestResponse;

/*
|--------------------------------------------------------------------------
| Autenticazione: login, refresh, logout, utente corrente (ADR 0004)
|--------------------------------------------------------------------------
*/

const AUTH_REFRESH_COOKIE = 'myerp_refresh';

/**
 * Esegue il login e restituisce la risposta.
 */
function authLogin(string $email, string $password = 'password'): TestResponse
{
    return test()->postJson('/api/v1/auth/login', ['email' => $email, 'password' => $password]);
}

/**
 * Valore del cookie del refresh token impostato nella risposta.
 */
function authRefreshCookie(TestResponse $response): string
{
    return $response->getCookie(AUTH_REFRESH_COOKIE, false)->getValue();
}

/**
 * Chiamata a /auth/refresh con il cookie indicato.
 *
 * - forgetGuards() azzera l'utente memorizzato dalla guardia tra una richiesta
 *   e l'altra dello stesso test, come avviene tra richieste HTTP reali;
 * - withCredentials() è necessario perché nei test Laravel non invia i cookie
 *   con le richieste JSON (postJson) se non viene richiesto esplicitamente.
 */
function authRefresh(string $cookie): TestResponse
{
    app('auth')->forgetGuards();

    return test()->withCredentials()
        ->withUnencryptedCookie(AUTH_REFRESH_COOKIE, $cookie)
        ->postJson('/api/v1/auth/refresh');
}

/**
 * Chiamata a /auth/me con l'access token indicato.
 */
function authMe(string $accessToken): TestResponse
{
    app('auth')->forgetGuards();

    return test()->withToken($accessToken)->getJson('/api/v1/auth/me');
}

describe('login', function () {
    it('restituisce l\'access token e imposta il refresh token in un cookie sicuro', function () {
        $user = User::factory()->admin()->create();

        $response = authLogin($user->email)
            ->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.role', 'admin')
            ->assertJsonMissingPath('data.refresh_token');

        $cookie = $response->getCookie(AUTH_REFRESH_COOKIE, false);
        expect($cookie->isHttpOnly())->toBeTrue()
            ->and($cookie->getSameSite())->toBe('strict')
            ->and($cookie->getPath())->toBe('/api/v1/auth')
            ->and(RefreshToken::query()->count())->toBe(1);
    });

    it('non distingue tra maiuscole e minuscole nell\'email', function () {
        $user = User::factory()->create(['email' => 'mario.rossi@example.com']);

        authLogin('Mario.Rossi@Example.com')->assertOk();
    });

    it('rifiuta una password errata', function () {
        $user = User::factory()->create();

        authLogin($user->email, 'sbagliata')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'invalid_credentials');
    });

    it('rifiuta un\'email inesistente con lo stesso errore', function () {
        authLogin('nessuno@example.com')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'invalid_credentials');
    });

    it('rifiuta un utente disattivato', function () {
        $user = User::factory()->inactive()->create();

        authLogin($user->email)
            ->assertForbidden()
            ->assertJsonPath('error.code', 'account_disabled');
    });

    it('blocca il login dopo troppi tentativi falliti, anche con la password corretta', function () {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            authLogin($user->email, 'sbagliata')->assertUnauthorized();
        }

        authLogin($user->email)
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'login_locked')
            ->assertJsonStructure(['error' => ['details' => ['retry_after_seconds']]]);
    });

    it('valida i campi obbligatori', function () {
        $this->postJson('/api/v1/auth/login', [])
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['email', 'password']]]);
    });
});

describe('access token', function () {
    it('permette di leggere l\'utente corrente', function () {
        $user = User::factory()->create();
        $token = authLogin($user->email)->json('data.access_token');

        authMe($token)->assertOk()->assertJsonPath('data.email', $user->email);
    });

    it('richiede l\'autenticazione', function () {
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'unauthenticated');
    });

    it('scade dopo la durata configurata', function () {
        $user = User::factory()->create();
        $token = authLogin($user->email)->json('data.access_token');

        $this->travel(6)->minutes();

        authMe($token)->assertUnauthorized();
    });
});

describe('refresh', function () {
    it('ruota il refresh token e restituisce un nuovo access token', function () {
        $user = User::factory()->create();
        $oldCookie = authRefreshCookie(authLogin($user->email));

        $response = authRefresh($oldCookie)->assertOk()->assertJsonStructure(['data' => ['access_token', 'expires_in']]);

        expect(authRefreshCookie($response))->not->toBe($oldCookie)
            ->and(RefreshToken::query()->whereNotNull('revoked_at')->count())->toBe(1);
    });

    it('revoca l\'intera sessione se un refresh token già usato viene ripresentato', function () {
        $user = User::factory()->create();
        $stolenCookie = authRefreshCookie(authLogin($user->email));
        $currentCookie = authRefreshCookie(authRefresh($stolenCookie));

        // Il token già ruotato viene riusato: possibile furto.
        authRefresh($stolenCookie)
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'invalid_refresh_token');

        // Anche il token legittimo più recente non è più valido.
        authRefresh($currentCookie)->assertUnauthorized();
    });

    it('rifiuta un refresh token scaduto', function () {
        $user = User::factory()->create();
        $cookie = authRefreshCookie(authLogin($user->email));

        $this->travel(13)->hours();

        authRefresh($cookie)->assertUnauthorized();
    });

    it('rifiuta la richiesta senza cookie', function () {
        $this->postJson('/api/v1/auth/refresh')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'invalid_refresh_token');
    });
});

describe('logout', function () {
    it('revoca access token e refresh token', function () {
        $user = User::factory()->create();
        $loginResponse = authLogin($user->email);
        $token = $loginResponse->json('data.access_token');
        $cookie = authRefreshCookie($loginResponse);

        $this->withToken($token)
            ->withCredentials()
            ->withUnencryptedCookie(AUTH_REFRESH_COOKIE, $cookie)
            ->postJson('/api/v1/auth/logout')
            ->assertNoContent();

        authMe($token)->assertUnauthorized();
        authRefresh($cookie)->assertUnauthorized();
    });
});
