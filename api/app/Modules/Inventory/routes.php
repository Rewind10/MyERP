<?php

use App\Modules\Inventory\Http\Controllers\WarehouseController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotte del modulo Inventory
|--------------------------------------------------------------------------
|
| Caricate da InventoryServiceProvider con il prefisso /api/v1.
| Il permesso "manage-warehouses" è definito nel modulo Identity (ruolo admin).
|
*/

Route::middleware(['auth:sanctum', 'can:manage-warehouses'])
    ->prefix('warehouses')
    ->name('warehouses.')
    ->group(function () {
        Route::get('/', [WarehouseController::class, 'index'])->name('index');
        Route::post('/', [WarehouseController::class, 'store'])->name('store');
        Route::get('/{warehouse}', [WarehouseController::class, 'show'])->name('show');
        Route::put('/{warehouse}', [WarehouseController::class, 'update'])->name('update');
        Route::post('/{warehouse}/activate', [WarehouseController::class, 'activate'])->name('activate');
        Route::post('/{warehouse}/deactivate', [WarehouseController::class, 'deactivate'])->name('deactivate');
    });
