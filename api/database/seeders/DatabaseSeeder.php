<?php

namespace Database\Seeders;

use App\Modules\Identity\Database\Seeders\IdentitySeeder;
use Illuminate\Database\Seeder;

/**
 * Seeder principale: richiama i seeder dei moduli nell'ordine corretto.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Esegue i seeder.
     */
    public function run(): void
    {
        $this->call([
            IdentitySeeder::class,
        ]);
    }
}
