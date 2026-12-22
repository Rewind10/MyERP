<?php

namespace App\Modules\Replenishment\Http\Resources;

use App\Modules\Replenishment\Http\Support\OrderRelations;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Elenco paginato di ordini: agent e hub di tutta la pagina si leggono con una chiamata
 * per contratto (OrderRelations).
 */
class ReplenishmentOrderCollection extends ResourceCollection
{
    /**
     * @var string
     */
    public $collects = ReplenishmentOrderResource::class;

    /**
     * @return array<int, mixed>
     */
    public function toArray(Request $request): array
    {
        $relations = OrderRelations::load(
            $this->collection->map(fn (ReplenishmentOrderResource $order) => $order->agent_id)->all(),
            $this->collection->map(fn (ReplenishmentOrderResource $order) => $order->warehouse_id)->all(),
        );

        return $this->collection
            ->map(fn (ReplenishmentOrderResource $order) => $order->withRelations($relations)->toArray($request))
            ->all();
    }
}
