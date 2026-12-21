<?php

namespace App\Modules\Inventory\Database\Seeders;

use App\Modules\Inventory\Models\Warehouse;
use Illuminate\Database\Seeder;

/**
 * Magazzini di esempio per la demo. Idempotente: rieseguito aggiorna gli stessi codici.
 * Indirizzi generici di fantasia: la demo è pubblica e non deve indicare luoghi reali.
 */
class InventorySeeder extends Seeder
{
    /**
     * Esegue il seeder.
     */
    public function run(): void
    {
        $warehouses = [
            ['code' => 'MAG-MI', 'name' => 'Magazzino Milano', 'address' => 'Via della Logistica 1', 'city' => 'Milano', 'province' => 'MI'],
            ['code' => 'MAG-BG', 'name' => 'Magazzino Bergamo', 'address' => 'Via della Logistica 2', 'city' => 'Bergamo', 'province' => 'BG'],
            ['code' => 'MAG-LC', 'name' => 'Magazzino Lecco', 'address' => 'Via della Logistica 3', 'city' => 'Lecco', 'province' => 'LC'],
        ];

        foreach ($warehouses as $warehouse) {
            Warehouse::query()->updateOrCreate(['code' => $warehouse['code']], [...$warehouse, 'is_active' => true]);
        }
    }
}
