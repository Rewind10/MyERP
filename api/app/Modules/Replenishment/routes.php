<?php

use App\Modules\Replenishment\Http\Controllers\ReplenishmentLineController;
use App\Modules\Replenishment\Http\Controllers\ReplenishmentOrderController;
use App\Modules\Replenishment\Http\Controllers\ReplenishmentTransitionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotte del modulo Replenishment
|--------------------------------------------------------------------------
|
| Caricate da ReplenishmentServiceProvider con il prefisso /api/v1.
| Permessi definiti nel modulo Identity: view-replenishment (admin, agent, operator),
| create-replenishment (agent), manage-replenishment (admin), receive-replenishment
| (operator). {order} è ristretto agli ordini visibili all'utente (OrderAccess).
| Catalogo completo degli endpoint: docs/api/endpoints.md
|
*/

Route::middleware(['auth:sanctum', 'can:view-replenishment'])
    ->prefix('replenishment-orders')
    ->name('replenishment-orders.')
    ->group(function () {
        Route::get('/', [ReplenishmentOrderController::class, 'index'])->name('index');
        Route::get('/{order}', [ReplenishmentOrderController::class, 'show'])->name('show');

        // Bozza e righe: agent.
        Route::middleware('can:create-replenishment')->group(function () {
            Route::post('/', [ReplenishmentOrderController::class, 'store'])->name('store');
            Route::put('/{order}', [ReplenishmentOrderController::class, 'update'])->name('update');
            Route::delete('/{order}', [ReplenishmentOrderController::class, 'destroy'])->name('destroy');
            Route::post('/{order}/submit', [ReplenishmentTransitionController::class, 'submit'])->name('submit');

            Route::scopeBindings()->group(function () {
                Route::post('/{order}/lines', [ReplenishmentLineController::class, 'store'])->name('lines.store');
                Route::put('/{order}/lines/{line}', [ReplenishmentLineController::class, 'update'])->name('lines.update');
                Route::delete('/{order}/lines/{line}', [ReplenishmentLineController::class, 'destroy'])->name('lines.destroy');
            });
        });

        // Decisione e spedizione: admin.
        Route::middleware('can:manage-replenishment')->group(function () {
            Route::post('/{order}/accept', [ReplenishmentTransitionController::class, 'accept'])->name('accept');
            Route::post('/{order}/reject', [ReplenishmentTransitionController::class, 'reject'])->name('reject');
            Route::post('/{order}/ship', [ReplenishmentTransitionController::class, 'ship'])->name('ship');
        });

        // Ricevimento: operator dell'hub di destinazione.
        Route::middleware('can:receive-replenishment')
            ->post('/{order}/receive', [ReplenishmentTransitionController::class, 'receive'])
            ->name('receive');
    });
