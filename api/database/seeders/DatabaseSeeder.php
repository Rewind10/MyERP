<?php

namespace Database\Seeders;

use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Customers\Database\Seeders\CustomersSeeder;
use App\Modules\Fulfillment\Database\Seeders\PickingSeeder;
use App\Modules\Identity\Database\Seeders\IdentitySeeder;
use App\Modules\Inventory\Database\Seeders\InventorySeeder;
use App\Modules\Inventory\Database\Seeders\StockSeeder;
use App\Modules\Replenishment\Database\Seeders\ReplenishmentSeeder;
use Illuminate\Database\Seeder;

/**
 * Seeder principale: richiama i seeder dei moduli nell'ordine corretto
 * (i magazzini prima degli utenti, che vi vengono assegnati; il catalogo dopo gli utenti,
 * perché gli articoli vengono assegnati agli agent; lo stesso vale per i customer;
 * le giacenze iniziali dopo il catalogo, perché seguono articoli e assegnazioni;
 * gli ordini per ultimi, perché muovono le giacenze: prima i rifornimenti, poi i prelievi).
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Esegue i seeder.
     */
    public function run(): void
    {
        $this->call([
            InventorySeeder::class,
            IdentitySeeder::class,
            CatalogSeeder::class,
            StockSeeder::class,
            CustomersSeeder::class,
            ReplenishmentSeeder::class,
            PickingSeeder::class,
        ]);
    }
}
