<?php

namespace App\Core\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ReflectionClass;

/**
 * Service provider di base per i moduli di dominio (ADR 0002).
 *
 * Ogni modulo in app/Modules/<Modulo> dichiara un proprio provider che estende
 * questa classe. Il provider base si occupa, in modo uniforme per tutti i moduli,
 * di caricare le risorse che seguono la struttura standard del modulo:
 *
 * - routes.php            → rotte del modulo, montate sotto il prefisso /api/v1
 *                           con il gruppo di middleware "api";
 * - Database/Migrations/  → migrazioni del modulo.
 *
 * In questo modo i provider dei moduli non ripetono lo stesso codice di caricamento
 * e contengono solo ciò che è specifico del modulo (binding dei contratti, policy, eventi).
 *
 * I provider dei moduli vanno registrati in bootstrap/providers.php.
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    /**
     * Prefisso comune a tutte le rotte delle API, comprensivo della versione (ADR 0015).
     */
    protected const API_PREFIX = 'api/v1';

    /**
     * Carica rotte e migrazioni del modulo, se presenti.
     *
     * I file vengono cercati nella cartella del modulo, ricavata dalla posizione
     * della classe concreta che estende questo provider.
     */
    public function boot(): void
    {
        $modulePath = $this->modulePath();

        // Rotte: caricate solo se il modulo espone endpoint e se la cache delle rotte
        // non è attiva (in produzione le rotte vengono lette da route:cache).
        $routesFile = $modulePath.'/routes.php';
        if (is_file($routesFile) && ! $this->app->routesAreCached()) {
            Route::prefix(self::API_PREFIX)
                ->middleware('api')
                ->group($routesFile);
        }

        // Migrazioni: registrate per i comandi artisan migrate.
        $migrationsPath = $modulePath.'/Database/Migrations';
        if (is_dir($migrationsPath)) {
            $this->loadMigrationsFrom($migrationsPath);
        }
    }

    /**
     * Restituisce il percorso assoluto della cartella del modulo.
     *
     * Il provider concreto si trova nella radice del modulo
     * (app/Modules/<Modulo>/<Modulo>ServiceProvider.php), quindi la cartella
     * del modulo coincide con quella del file della classe.
     */
    protected function modulePath(): string
    {
        $fileName = (new ReflectionClass(static::class))->getFileName();

        return dirname((string) $fileName);
    }
}
