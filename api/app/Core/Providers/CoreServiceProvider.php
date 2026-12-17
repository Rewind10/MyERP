<?php

namespace App\Core\Providers;

use App\Core\Settings\Contracts\Settings;
use App\Core\Settings\DatabaseSettings;
use Illuminate\Support\ServiceProvider;

/**
 * Service provider dell'infrastruttura comune (Core).
 *
 * Registra i servizi trasversali usati da tutti i moduli:
 * - il contratto Settings con la sua implementazione su database (ADR 0012);
 * - le migrazioni del Core (tabella settings).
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
     * Carica le migrazioni del Core.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/Database/Migrations');
    }
}
