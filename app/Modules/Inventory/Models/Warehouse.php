<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Inventory\Database\Factories\WarehouseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Magazzino (hub) in cui operano agent e operator.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string $address
 * @property string $city
 * @property string $province
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['code', 'name', 'address', 'city', 'province', 'is_active'])]
class Warehouse extends Model
{
    /** @use HasFactory<WarehouseFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * Solo magazzini attivi.
     *
     * @param  Builder<Warehouse>  $query
     * @return Builder<Warehouse>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Factory del modello, nel modulo.
     */
    protected static function newFactory(): WarehouseFactory
    {
        return WarehouseFactory::new();
    }
}
