<?php

namespace App\Modules\Customers;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Customers\Contracts\CustomerDirectory;
use App\Modules\Customers\Services\EloquentCustomerDirectory;

/**
 * Service provider del modulo Customers: anagrafica dei customer (destinatari degli
 * ordini di prelievo) e loro associazione agli agent.
 *
 * Rotte e migrazioni sono caricate dal provider base (ModuleServiceProvider).
 * I permessi (view-customers, create-customers, manage-customers) sono definiti nel
 * modulo Identity, che conosce i ruoli.
 */
class CustomersServiceProvider extends ModuleServiceProvider
{
    /**
     * Contratti pubblici del modulo.
     */
    public function register(): void
    {
        $this->app->bind(CustomerDirectory::class, EloquentCustomerDirectory::class);
    }
}
