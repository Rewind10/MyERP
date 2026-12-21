<?php

namespace App\Modules\Inventory;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Inventory\Contracts\WarehouseDirectory;
use App\Modules\Inventory\Services\EloquentWarehouseDirectory;

/**
 * Service provider del modulo Inventory (magazzini; dal passo 4 stock e movimenti).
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
    }
}
