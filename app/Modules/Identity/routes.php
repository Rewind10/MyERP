<?php

use App\Modules\Identity\Http\Controllers\AuthController;
use App\Modules\Identity\Http\Controllers\UserController;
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

// Autenticazione. I nomi delle rotte (auth.*) sono usati dal middleware
// EnsurePasswordChanged per le rotte consentite con una password temporanea.
Route::prefix('auth')->name('auth.')->group(function () {
    // Pubbliche: il login ha il proprio blocco dei tentativi (LoginUser),
    // il refresh è autenticato dal cookie del refresh token.
    Route::post('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/refresh', [AuthController::class, 'refresh'])->name('refresh');

    // Modalità demo ("Accedi come…"): elenco degli account e accesso senza password,
    // con un numero limitato di accessi per IP (config myerp.demo).
    Route::get('/demo-accounts', [AuthController::class, 'demoAccounts'])->name('demo-accounts');
    Route::post('/demo-login', [AuthController::class, 'demoLogin'])
        ->middleware('throttle:'.(int) config('myerp.demo.throttle_per_minute').',1')
        ->name('demo-login');

    // Richiedono un access token valido (header Authorization: Bearer).
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::post('/password', [AuthController::class, 'changePassword'])->name('password');
    });
});

// Gestione degli utenti: su gestisce gli admin, admin gestisce agent e operator (UserPolicy).
Route::middleware('auth:sanctum')->prefix('users')->name('users.')->group(function () {
    Route::get('/', [UserController::class, 'index'])->name('index');
    Route::post('/', [UserController::class, 'store'])->name('store');
    Route::get('/{user}', [UserController::class, 'show'])->name('show');
    Route::put('/{user}', [UserController::class, 'update'])->name('update');
    Route::post('/{user}/activate', [UserController::class, 'activate'])->name('activate');
    Route::post('/{user}/deactivate', [UserController::class, 'deactivate'])->name('deactivate');
    Route::post('/{user}/reset-password', [UserController::class, 'resetPassword'])->name('reset-password');
});
