<?php

namespace App\Modules\Fulfillment;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Fulfillment\Http\Support\PickingAccess;
use Illuminate\Support\Facades\Route;

/**
 * Service provider del modulo Fulfillment: ordini di prelievo dalla giacenza dell'agent
 * nel suo hub verso i suoi clienti.
 *
 * Rotte e migrazioni sono caricate dal provider base (ModuleServiceProvider).
 * I permessi (view-, create-, process-picking) sono definiti nel modulo Identity.
 */
class FulfillmentServiceProvider extends ModuleServiceProvider
{
    /**
     * Rotte e migrazioni (provider base) e binding di {picking}: l'ordine nell'URL si cerca
     * solo tra quelli visibili all'utente autenticato, così un ordine altrui risponde 404.
     */
    public function boot(): void
    {
        parent::boot();

        Route::bind('picking', fn (string $value) => PickingAccess::visibleTo(request()->user())->findOrFail((int) $value));
    }
}
