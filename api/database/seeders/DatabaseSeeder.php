<?php

namespace Database\Seeders;

use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Identity\Database\Seeders\IdentitySeeder;
use App\Modules\Inventory\Database\Seeders\InventorySeeder;
use Illuminate\Database\Seeder;

/**
 * Seeder principale: richiama i seeder dei moduli nell'ordine corretto
 * (i magazzini prima degli utenti, che vi vengono assegnati; il catalogo dopo gli utenti,
 * perché gli articoli vengono assegnati agli agent).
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
        ]);
    }
}
