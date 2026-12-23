<?php

namespace App\Core\Providers;

use App\Core\Console\DemoResetCommand;
use App\Core\Settings\Contracts\Settings;
use App\Core\Settings\DatabaseSettings;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Service provider dell'infrastruttura comune (Core).
 *
 * Registra i servizi trasversali usati da tutti i moduli:
 * - il contratto Settings con la sua implementazione su database (ADR 0012);
 * - le migrazioni del Core (tabella settings);
 * - le rotte della sezione "Impostazioni" (/api/v1/settings).
 */
class CoreServiceProvider extends ServiceProvider
{
    /**
     * Registra i binding nel container.
     *
     * Settings è un singleton: una sola istanza per richiesta, che riusa
     * la stessa connessione alla cache.
     */
    public function register(): void
    {
        $this->app->singleton(Settings::class, DatabaseSettings::class);
    }

    /**
     * Carica migrazioni, comandi e rotte del Core.
     *
     * Le rotte usano lo stesso prefisso dei moduli (ModuleServiceProvider::API_PREFIX).
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/Database/Migrations');

        // Comandi artisan del Core (fuori da app/Console, non trovati in automatico).
        if ($this->app->runningInConsole()) {
            $this->commands([DemoResetCommand::class]);
        }

        if (! $this->app->routesAreCached()) {
            Route::prefix(ModuleServiceProvider::API_PREFIX)
                ->middleware('api')
                ->group(dirname(__DIR__).'/Settings/Http/routes.php');
        }
    }
}
