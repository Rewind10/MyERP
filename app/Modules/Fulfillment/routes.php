<?php

use App\Modules\Fulfillment\Http\Controllers\PickingLineController;
use App\Modules\Fulfillment\Http\Controllers\PickingOrderController;
use App\Modules\Fulfillment\Http\Controllers\PickingTransitionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotte del modulo Fulfillment
|--------------------------------------------------------------------------
|
| Caricate da FulfillmentServiceProvider con il prefisso /api/v1.
| Permessi definiti nel modulo Identity: view-picking (admin, agent, operator),
| create-picking (agent), process-picking (operator). {picking} è ristretto agli ordini
| visibili all'utente (PickingAccess). Catalogo completo: docs/api/endpoints.md
|
*/

Route::middleware(['auth:sanctum', 'can:view-picking'])
    ->prefix('picking-orders')
    ->name('picking-orders.')
    ->group(function () {
        Route::get('/', [PickingOrderController::class, 'index'])->name('index');
        Route::get('/{picking}', [PickingOrderController::class, 'show'])->name('show');

        // Bozza e righe: agent.
        Route::middleware('can:create-picking')->group(function () {
            Route::post('/', [PickingOrderController::class, 'store'])->name('store');
            Route::put('/{picking}', [PickingOrderController::class, 'update'])->name('update');
            Route::delete('/{picking}', [PickingOrderController::class, 'destroy'])->name('destroy');
            Route::post('/{picking}/submit', [PickingTransitionController::class, 'submit'])->name('submit');

            Route::scopeBindings()->group(function () {
                Route::post('/{picking}/lines', [PickingLineController::class, 'store'])->name('lines.store');
                Route::put('/{picking}/lines/{line}', [PickingLineController::class, 'update'])->name('lines.update');
                Route::delete('/{picking}/lines/{line}', [PickingLineController::class, 'destroy'])->name('lines.destroy');
            });
        });

        // Lavorazione nell'hub: operator.
        Route::middleware('can:process-picking')->group(function () {
            Route::post('/{picking}/start', [PickingTransitionController::class, 'start'])->name('start');
            Route::post('/{picking}/prepare', [PickingTransitionController::class, 'prepare'])->name('prepare');
            Route::post('/{picking}/ship', [PickingTransitionController::class, 'ship'])->name('ship');
            Route::post('/{picking}/reject', [PickingTransitionController::class, 'reject'])->name('reject');
        });
    });
