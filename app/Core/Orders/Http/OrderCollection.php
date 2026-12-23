<?php

namespace App\Core\Orders\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Base degli elenchi paginati di ordini: agent e hub di tutta la pagina si leggono con una
 * chiamata per contratto (OrderRelations). Le sottoclassi indicano la risorsa in $collects.
 */
abstract class OrderCollection extends ResourceCollection
{
    /**
     * @return array<int, mixed>
     */
    public function toArray(Request $request): array
    {
        $relations = OrderRelations::load(
            $this->collection->map(fn (OrderResource $order) => $order->agent_id)->all(),
            $this->collection->map(fn (OrderResource $order) => $order->warehouse_id)->all(),
        );

        return $this->collection
            ->map(fn (OrderResource $order) => $order->withRelations($relations)->toArray($request))
            ->all();
    }
}
