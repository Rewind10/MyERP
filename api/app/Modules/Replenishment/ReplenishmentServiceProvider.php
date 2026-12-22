<?php

namespace App\Modules\Replenishment;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Replenishment\Contracts\ReplenishmentDirectory;
use App\Modules\Replenishment\Http\Support\OrderAccess;
use App\Modules\Replenishment\Services\EloquentReplenishmentDirectory;
use Illuminate\Support\Facades\Route;

/**
 * Service provider del modulo Replenishment: ordini di rifornimento dagli agent alla sede.
 *
 * Rotte e migrazioni sono caricate dal provider base (ModuleServiceProvider).
 * I permessi (view-, create-, manage-, receive-replenishment) sono definiti nel modulo
 * Identity, che conosce i ruoli.
 */
class ReplenishmentServiceProvider extends ModuleServiceProvider
{
    /**
     * Contratti pubblici del modulo.
     */
    public function register(): void
    {
        $this->app->bind(ReplenishmentDirectory::class, EloquentReplenishmentDirectory::class);
    }

    /**
     * Rotte e migrazioni (provider base) e binding di {order}: l'ordine nell'URL si cerca
     * solo tra quelli visibili all'utente autenticato, così un ordine altrui risponde 404.
     */
    public function boot(): void
    {
        parent::boot();

        Route::bind('order', fn (string $value) => OrderAccess::visibleTo(request()->user())->findOrFail((int) $value));
    }
}
