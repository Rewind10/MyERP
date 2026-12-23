<?php

namespace App\Modules\Inventory;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Inventory\Contracts\StockDirectory;
use App\Modules\Inventory\Contracts\StockLedger;
use App\Modules\Inventory\Contracts\WarehouseDirectory;
use App\Modules\Inventory\Services\EloquentStockDirectory;
use App\Modules\Inventory\Services\EloquentWarehouseDirectory;
use App\Modules\Inventory\Services\StockService;

/**
 * Service provider del modulo Inventory: hub (magazzini), giacenze e movimenti.
 *
 * Rotte e migrazioni sono caricate dal provider base (ModuleServiceProvider).
 */
class InventoryServiceProvider extends ModuleServiceProvider
{
    /**
     * Contratti pubblici del modulo.
     */
    public function register(): void
    {
        $this->app->bind(WarehouseDirectory::class, EloquentWarehouseDirectory::class);
        $this->app->bind(StockDirectory::class, EloquentStockDirectory::class);
        $this->app->bind(StockLedger::class, StockService::class);
    }
}
