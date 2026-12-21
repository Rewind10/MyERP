<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Contracts\WarehouseDirectory;
use App\Modules\Inventory\Models\Warehouse;

/**
 * Implementazione del contratto WarehouseDirectory sul modello Warehouse.
 */
class EloquentWarehouseDirectory implements WarehouseDirectory
{
    /**
     * {@inheritDoc}
     */
    public function isActive(int $warehouseId): bool
    {
        return Warehouse::query()->whereKey($warehouseId)->where('is_active', true)->exists();
    }

    /**
     * {@inheritDoc}
     */
    public function namesByIds(array $warehouseIds): array
    {
        if ($warehouseIds === []) {
            return [];
        }

        /** @var array<int, string> $names */
        $names = Warehouse::query()
            ->whereKey(array_unique($warehouseIds))
            ->pluck('name', 'id')
            ->all();

        return $names;
    }

    /**
     * {@inheritDoc}
     */
    public function activeIds(): array
    {
        /** @var list<int> $ids */
        $ids = Warehouse::query()->where('is_active', true)->orderBy('code')->pluck('id')->all();

        return $ids;
    }
}
