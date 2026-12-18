<?php

use App\Core\Settings\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotte delle impostazioni di sistema
|--------------------------------------------------------------------------
|
| Caricate dal CoreServiceProvider con il prefisso /api/v1.
| Il permesso "manage-settings" è definito nel modulo Identity (ruolo su):
| il Core usa solo il nome del permesso e non conosce i ruoli.
|
*/

Route::middleware(['auth:sanctum', 'can:manage-settings'])
    ->prefix('settings')
    ->group(function () {
        Route::get('/', [SettingController::class, 'index']);
        Route::put('/{key}', [SettingController::class, 'update']);
        Route::delete('/{key}', [SettingController::class, 'destroy']);
    });
