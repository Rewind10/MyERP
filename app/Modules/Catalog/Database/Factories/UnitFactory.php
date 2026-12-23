<?php

namespace App\Modules\Catalog\Database\Factories;

use App\Modules\Catalog\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Factory delle unità di misura per test e dati di esempio.
 *
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    /**
     * @var class-string<Unit>
     */
    protected $model = Unit::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => Str::upper(fake()->unique()->lexify('U???')),
            'name' => ucfirst(fake()->word()),
            'decimals' => 0,
            'is_active' => true,
        ];
    }

    /** Unità con le cifre decimali indicate (es. 3 per i chilogrammi). */
    public function decimals(int $decimals): static
    {
        return $this->state(['decimals' => $decimals]);
    }
}
