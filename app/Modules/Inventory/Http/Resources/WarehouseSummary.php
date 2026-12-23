<?php

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Models\Warehouse;

/**
 * Hub in forma ridotta { id, code, name } per giacenze e movimenti.
 */
final class WarehouseSummary
{
    /**
     * @return array{id: int, code: string, name: string}|null
     */
    public static function from(?Warehouse $warehouse): ?array
    {
        return $warehouse !== null
            ? ['id' => $warehouse->id, 'code' => $warehouse->code, 'name' => $warehouse->name]
            : null;
    }
}
