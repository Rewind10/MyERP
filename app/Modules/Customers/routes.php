<?php

use App\Modules\Customers\Http\Controllers\CustomerController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotte del modulo Customers
|--------------------------------------------------------------------------
|
| Caricate da CustomersServiceProvider con il prefisso /api/v1.
| Permessi (definiti nel modulo Identity):
| - view-customers   admin e agent: elenco, dettaglio, modifica (l'agent solo i propri);
| - create-customers agent: creazione;
| - manage-customers admin: attivazione, disattivazione, agent associati.
| Il parametro {customer} è un id: la visibilità è verificata dal controller.
|
*/

Route::middleware('auth:sanctum')->prefix('customers')->name('customers.')->group(function () {
    Route::middleware('can:view-customers')->group(function () {
        Route::get('/', [CustomerController::class, 'index'])->name('index');
        Route::get('/{customer}', [CustomerController::class, 'show'])->whereNumber('customer')->name('show');
        Route::put('/{customer}', [CustomerController::class, 'update'])->whereNumber('customer')->name('update');
    });

    Route::post('/', [CustomerController::class, 'store'])->middleware('can:create-customers')->name('store');

    Route::middleware('can:manage-customers')->group(function () {
        Route::post('/{customer}/activate', [CustomerController::class, 'activate'])
            ->whereNumber('customer')
            ->name('activate');
        Route::post('/{customer}/deactivate', [CustomerController::class, 'deactivate'])
            ->whereNumber('customer')
            ->name('deactivate');
        Route::post('/{customer}/agents', [CustomerController::class, 'attachAgent'])
            ->whereNumber('customer')
            ->name('agents.attach');
        Route::delete('/{customer}/agents/{agent}', [CustomerController::class, 'detachAgent'])
            ->whereNumber(['customer', 'agent'])
            ->name('agents.detach');
    });
});
