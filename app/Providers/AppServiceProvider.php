<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

/**
 * Service provider generale dell'applicazione.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Registra i servizi dell'applicazione.
     */
    public function register(): void
    {
        //
    }

    /**
     * Configurazione all'avvio.
     *
     * Modalità "strict" di Eloquent fuori dalla produzione: solleva un'eccezione
     * in caso di lazy loading (problema N+1), di attributi non assegnabili
     * scartati silenziosamente e di accesso ad attributi non caricati.
     * Gli errori emergono in sviluppo e nei test invece che in produzione.
     */
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
