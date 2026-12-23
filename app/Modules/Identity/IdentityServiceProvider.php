<?php

namespace App\Modules\Identity;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Identity\Enums\UserRole;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Policies\UserPolicy;
use App\Modules\Identity\Services\EloquentUserDirectory;
use Illuminate\Support\Facades\Gate;

/**
 * Service provider del modulo Identity (utenti, ruoli, autenticazione).
 *
 * Rotte e migrazioni sono caricate dal provider base (ModuleServiceProvider).
 * Qui sono registrati il contratto pubblico del modulo e i permessi legati ai ruoli
 * (ADR 0005): il modulo Identity è l'unico che conosce i ruoli, gli altri moduli
 * usano solo il nome del permesso.
 */
class IdentityServiceProvider extends ModuleServiceProvider
{
    /**
     * Contratti pubblici del modulo.
     */
    public function register(): void
    {
        $this->app->bind(UserDirectory::class, EloquentUserDirectory::class);
    }

    /**
     * Carica le risorse del modulo e definisce i permessi.
     */
    public function boot(): void
    {
        parent::boot();

        Gate::policy(User::class, UserPolicy::class);

        // Impostazioni di sistema: solo il super admin (ADR 0012).
        Gate::define('manage-settings', fn (User $user) => $user->hasRole(UserRole::Su));

        // Anagrafica dei magazzini: admin (sede centrale).
        Gate::define('manage-warehouses', fn (User $user) => $user->hasRole(UserRole::Admin));

        // Catalogo (articoli, categorie, unità di misura, assegnazioni): admin.
        Gate::define('manage-catalog', fn (User $user) => $user->hasRole(UserRole::Admin));

        // Customer: l'admin li vede e gestisce tutti (disattivazione, agent associati);
        // l'agent li crea e vede o modifica solo i propri.
        Gate::define('view-customers', fn (User $user) => $user->hasRole(UserRole::Admin) || $user->hasRole(UserRole::Agent));
        Gate::define('create-customers', fn (User $user) => $user->hasRole(UserRole::Agent));
        Gate::define('manage-customers', fn (User $user) => $user->hasRole(UserRole::Admin));

        // Articoli assegnati a sé stessi (con la giacenza massima): agent.
        Gate::define('view-own-articles', fn (User $user) => $user->hasRole(UserRole::Agent));

        // Giacenze e movimenti di magazzino: l'admin vede tutto e rettifica la giacenza
        // della sede; l'agent vede solo le proprie giacenze, l'operator quelle del suo hub.
        Gate::define('view-stock', fn (User $user) => $user->hasRole(UserRole::Admin)
            || $user->hasRole(UserRole::Agent)
            || $user->hasRole(UserRole::Operator));
        Gate::define('view-all-stock', fn (User $user) => $user->hasRole(UserRole::Admin));
        Gate::define('view-own-stock', fn (User $user) => $user->hasRole(UserRole::Agent));
        Gate::define('manage-stock', fn (User $user) => $user->hasRole(UserRole::Admin));

        // Ordini di rifornimento: l'agent crea e invia i propri, l'admin li accetta, rifiuta
        // e spedisce, l'operator conferma il ricevimento nel proprio hub.
        Gate::define('view-replenishment', fn (User $user) => $user->hasRole(UserRole::Admin)
            || $user->hasRole(UserRole::Agent)
            || $user->hasRole(UserRole::Operator));
        Gate::define('create-replenishment', fn (User $user) => $user->hasRole(UserRole::Agent));
        Gate::define('manage-replenishment', fn (User $user) => $user->hasRole(UserRole::Admin));
        Gate::define('receive-replenishment', fn (User $user) => $user->hasRole(UserRole::Operator));

        // Ordini di prelievo: l'agent crea e invia i propri, l'operator li lavora nel proprio
        // hub, l'admin li consulta.
        Gate::define('view-picking', fn (User $user) => $user->hasRole(UserRole::Admin)
            || $user->hasRole(UserRole::Agent)
            || $user->hasRole(UserRole::Operator));
        Gate::define('create-picking', fn (User $user) => $user->hasRole(UserRole::Agent));
        Gate::define('process-picking', fn (User $user) => $user->hasRole(UserRole::Operator));
    }
}
