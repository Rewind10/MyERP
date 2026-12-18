<?php

namespace App\Modules\Identity;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Identity\Enums\UserRole;
use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Service provider del modulo Identity (utenti, ruoli, autenticazione).
 *
 * Rotte e migrazioni sono caricate dal provider base (ModuleServiceProvider).
 * Qui sono definiti i permessi legati ai ruoli (ADR 0005): il modulo Identity
 * è l'unico che conosce i ruoli, gli altri usano solo il nome del permesso.
 */
class IdentityServiceProvider extends ModuleServiceProvider
{
    /**
     * Carica le risorse del modulo e definisce i permessi.
     */
    public function boot(): void
    {
        parent::boot();

        // Impostazioni di sistema: solo il super admin (ADR 0012).
        Gate::define('manage-settings', fn (User $user) => $user->hasRole(UserRole::Su));
    }
}
