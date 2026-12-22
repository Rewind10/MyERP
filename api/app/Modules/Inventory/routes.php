<?php

use App\Modules\Inventory\Http\Controllers\StockAdjustmentController;
use App\Modules\Inventory\Http\Controllers\StockLevelController;
use App\Modules\Inventory\Http\Controllers\StockMovementController;
use App\Modules\Inventory\Http\Controllers\WarehouseController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotte del modulo Inventory
|--------------------------------------------------------------------------
|
| Caricate da InventoryServiceProvider con il prefisso /api/v1.
| I permessi (manage-warehouses, view-stock, manage-stock) sono definiti nel modulo
| Identity. Catalogo completo degli endpoint: docs/api/endpoints.md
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

// Giacenze e movimenti: visibilità per ruolo nei controller (StockQuery::visibleTo).
Route::middleware(['auth:sanctum', 'can:view-stock'])->group(function () {
    Route::get('/stock-levels', [StockLevelController::class, 'index'])->name('stock-levels.index');
    Route::get('/stock-movements', [StockMovementController::class, 'index'])->name('stock-movements.index');
});

// Rettifiche inventariali della sede: admin.
Route::middleware(['auth:sanctum', 'can:manage-stock'])
    ->post('/stock-adjustments', [StockAdjustmentController::class, 'store'])
    ->name('stock-adjustments.store');
