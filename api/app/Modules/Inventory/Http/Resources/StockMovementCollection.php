<?php

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Http\Support\StockRelations;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Elenco paginato di movimenti: articoli, agent e autori di tutta la pagina si leggono
 * con una chiamata per contratto (StockRelations).
 */
class StockMovementCollection extends ResourceCollection
{
    /**
     * @var string
     */
    public $collects = StockMovementResource::class;

    /**
     * @return array<int, mixed>
     */
    public function toArray(Request $request): array
    {
        $relations = StockRelations::load(
            $this->collection->map(fn (StockMovementResource $movement) => $movement->article_id)->all(),
            $this->collection->flatMap(fn (StockMovementResource $movement) => [$movement->agent_id, $movement->user_id])->all(),
        );

        return $this->collection
            ->map(fn (StockMovementResource $movement) => $movement->withRelations($relations)->toArray($request))
            ->all();
    }
}
