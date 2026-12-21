<?php

namespace App\Modules\Identity\Services;

use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Implementazione del contratto UserDirectory sui modelli del modulo Identity.
 */
class EloquentUserDirectory implements UserDirectory
{
    /**
     * {@inheritDoc}
     */
    public function countActiveInWarehouse(int $warehouseId): int
    {
        return User::query()
            ->where('is_active', true)
            ->whereHas('profile', fn (Builder $query) => $query->where('warehouse_id', $warehouseId))
            ->count();
    }
}
