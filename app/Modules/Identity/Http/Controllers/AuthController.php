<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Core\Http\ApiExceptionRenderer;
use App\Modules\Identity\Actions\ChangePassword;
use App\Modules\Identity\Actions\DemoLogin;
use App\Modules\Identity\Actions\LoginUser;
use App\Modules\Identity\Actions\LogoutUser;
use App\Modules\Identity\Actions\RefreshSession;
use App\Modules\Identity\Data\AuthTokens;
use App\Modules\Identity\Exceptions\InvalidRefreshTokenException;
use App\Modules\Identity\Http\Requests\ChangePasswordRequest;
use App\Modules\Identity\Http\Requests\DemoLoginRequest;
use App\Modules\Identity\Http\Requests\LoginRequest;
use App\Modules\Identity\Http\Resources\AuthTokenResource;
use App\Modules\Identity\Http\Resources\UserResource;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\DemoAccounts;
use App\Modules\Identity\Support\RefreshTokenCookie;
use App\Modules\Inventory\Contracts\WarehouseDirectory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Endpoint di autenticazione (ADR 0004).
 *
 * Controller "sottile": legge la richiesta, delega alle Actions e costruisce
 * la risposta. Tutta la logica sta nelle Actions e nel TokenService.
 */
class AuthController
{
    /**
     * POST /api/v1/auth/login
     *
     * Restituisce l'access token nel corpo e imposta il cookie del refresh token.
     */
    public function login(LoginRequest $request, LoginUser $login): JsonResponse
    {
        $tokens = $login->execute(
            (string) $request->validated('email'),
            (string) $request->validated('password'),
            $request->ip(),
            $request->userAgent(),
        );

        return $this->tokenResponse($tokens);
    }

    /**
     * GET /api/v1/auth/demo-accounts
     *
     * Account demo proposti nella pagina di login ("Accedi come…"): ruolo e nome.
     * Con la modalità demo spenta l'elenco è vuoto e il front-end non mostra nulla.
     */
    public function demoAccounts(DemoAccounts $accounts): JsonResponse
    {
        return response()->json(['data' => [
            'enabled' => $accounts->enabled(),
            'accounts' => array_map(fn (User $user) => [
                'role' => $user->role->value,
                'name' => trim(($user->profile->first_name ?? '').' '.($user->profile->last_name ?? '')),
            ], $accounts->users()),
        ]]);
    }

    /**
     * POST /api/v1/auth/demo-login
     *
     * Accesso con l'account demo del ruolo indicato; stessa risposta del login.
     */
    public function demoLogin(DemoLoginRequest $request, DemoLogin $login): JsonResponse
    {
        return $this->tokenResponse($login->execute($request->role(), $request->ip(), $request->userAgent()));
    }

    /**
     * POST /api/v1/auth/refresh
     *
     * Ruota il refresh token letto dal cookie e restituisce un nuovo access token.
     * Se il token non è valido elimina anche il cookie dal browser.
     */
    public function refresh(Request $request, RefreshSession $refresh): JsonResponse
    {
        try {
            $tokens = $refresh->execute(
                $request->cookie(RefreshTokenCookie::name()),
                $request->ip(),
                $request->userAgent(),
            );
        } catch (InvalidRefreshTokenException $e) {
            // Il rendering dell'errore è quello standard (401): qui si aggiunge solo
            // la cancellazione del cookie, che non avrebbe più alcuna utilità.
            return $this->errorWithForgottenCookie($e, $request);
        }

        return $this->tokenResponse($tokens);
    }

    /**
     * POST /api/v1/auth/logout
     *
     * Revoca access token e refresh token della sessione ed elimina il cookie.
     */
    public function logout(Request $request, LogoutUser $logout): Response
    {
        /** @var User $user */
        $user = $request->user();

        $logout->execute($user, $request->cookie(RefreshTokenCookie::name()));

        return response()->noContent()->withCookie(RefreshTokenCookie::forget());
    }

    /**
     * GET /api/v1/auth/me
     *
     * Utente autenticato con ruolo, profilo e magazzino.
     */
    public function me(Request $request, WarehouseDirectory $warehouses): UserResource
    {
        /** @var User $user */
        $user = $request->user();
        $warehouseId = $user->profile?->warehouse_id;

        return (new UserResource($user))
            ->withWarehouseName($warehouseId !== null ? ($warehouses->namesByIds([$warehouseId])[$warehouseId] ?? null) : null);
    }

    /**
     * POST /api/v1/auth/password
     *
     * Cambio della propria password (obbligatorio dopo una password temporanea).
     */
    public function changePassword(ChangePasswordRequest $request, ChangePassword $change): UserResource
    {
        /** @var User $user */
        $user = $request->user();

        return new UserResource($change->execute($user, (string) $request->validated('password')));
    }

    /**
     * Risposta con access token nel corpo e refresh token nel cookie.
     */
    private function tokenResponse(AuthTokens $tokens): JsonResponse
    {
        return (new AuthTokenResource($tokens))
            ->response()
            ->withCookie(RefreshTokenCookie::make($tokens->refreshToken, $tokens->refreshTokenExpiresAt));
    }

    /**
     * Risposta di errore standard con l'eliminazione del cookie del refresh token.
     */
    private function errorWithForgottenCookie(InvalidRefreshTokenException $e, Request $request): JsonResponse
    {
        /** @var JsonResponse $response */
        $response = (new ApiExceptionRenderer)($e, $request);

        return $response->withCookie(RefreshTokenCookie::forget());
    }
}
