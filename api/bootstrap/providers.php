<?php

use App\Core\Providers\CoreServiceProvider;
use App\Modules\Catalog\CatalogServiceProvider;
use App\Modules\Customers\CustomersServiceProvider;
use App\Modules\Fulfillment\FulfillmentServiceProvider;
use App\Modules\Identity\IdentityServiceProvider;
use App\Modules\Inventory\InventoryServiceProvider;
use App\Modules\Replenishment\ReplenishmentServiceProvider;
use App\Providers\AppServiceProvider;

/*
| Provider registrati all'avvio: Core per primo, poi i moduli di dominio
| (ognuno estende App\Core\Providers\ModuleServiceProvider).
*/
return [
    AppServiceProvider::class,
    CoreServiceProvider::class,
    IdentityServiceProvider::class,
    InventoryServiceProvider::class,
    CatalogServiceProvider::class,
    CustomersServiceProvider::class,
    ReplenishmentServiceProvider::class,
    FulfillmentServiceProvider::class,
];
