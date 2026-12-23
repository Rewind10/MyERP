<?php

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Inventory\Contracts\WarehouseDirectory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Elenco paginato di utenti.
 *
 * I nomi dei magazzini di tutta la pagina vengono letti con UNA sola chiamata al
 * contratto di Inventory (niente N+1 e nessun accesso diretto alle tabelle di un altro modulo).
 */
class UserCollection extends ResourceCollection
{
    /**
     * Risorsa usata per ogni elemento.
     *
     * @var string
     */
    public $collects = UserResource::class;

    /**
     * @return array<int, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var list<int> $warehouseIds */
        $warehouseIds = $this->collection
            ->map(fn (UserResource $user) => $user->profile?->warehouse_id)
            ->filter()
            ->values()
            ->all();

        $names = app(WarehouseDirectory::class)->namesByIds($warehouseIds);

        return $this->collection
            ->map(fn (UserResource $user) => $user
                ->withWarehouseName($names[$user->profile?->warehouse_id] ?? null)
                ->toArray($request))
            ->all();
    }
}
