<?php

namespace App\Modules\Inventory\Database\Factories;

use App\Modules\Inventory\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Factory dei magazzini per test e dati di esempio.
 *
 * @extends Factory<Warehouse>
 */
class WarehouseFactory extends Factory
{
    /**
     * @var class-string<Warehouse>
     */
    protected $model = Warehouse::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $city = fake()->city();

        return [
            'code' => 'MAG-'.Str::upper(Str::random(5)),
            'name' => 'Magazzino '.$city,
            'address' => fake()->streetAddress(),
            'city' => $city,
            'province' => Str::upper(fake()->lexify('??')),
            'is_active' => true,
        ];
    }

    /** Magazzino disattivato. */
    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
