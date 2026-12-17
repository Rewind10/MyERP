<?php

use App\Modules\Identity\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotte del modulo Identity
|--------------------------------------------------------------------------
|
| Caricate da IdentityServiceProvider con il prefisso /api/v1.
| Catalogo completo degli endpoint: docs/api/endpoints.md
|
*/

Route::prefix('auth')->group(function () {
    // Pubbliche: il login ha il proprio blocco dei tentativi (LoginUser),
    // il refresh è autenticato dal cookie del refresh token.
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/refresh', [AuthController::class, 'refresh']);

    // Richiedono un access token valido (header Authorization: Bearer).
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});
