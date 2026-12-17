<?php

namespace App\Modules\Identity;

use App\Core\Providers\ModuleServiceProvider;

/**
 * Service provider del modulo Identity (utenti, ruoli, autenticazione).
 *
 * Rotte e migrazioni sono caricate dal provider base (ModuleServiceProvider).
 * Qui andranno i binding dei contratti pubblici del modulo e le policy,
 * quando verranno introdotti.
 */
class IdentityServiceProvider extends ModuleServiceProvider {}
