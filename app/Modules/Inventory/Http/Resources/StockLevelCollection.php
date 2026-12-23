<?php

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Http\Support\StockRelations;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Elenco paginato di giacenze: articoli e agent di tutta la pagina si leggono con
 * una chiamata per contratto (StockRelations).
 */
class StockLevelCollection extends ResourceCollection
{
    /**
     * @var string
     */
    public $collects = StockLevelResource::class;

    /**
     * @return array<int, mixed>
     */
    public function toArray(Request $request): array
    {
        $relations = StockRelations::load(
            $this->collection->map(fn (StockLevelResource $level) => $level->article_id)->all(),
            $this->collection->map(fn (StockLevelResource $level) => $level->agent_id)->all(),
        );

        return $this->collection
            ->map(fn (StockLevelResource $level) => $level->withRelations($relations)->toArray($request))
            ->all();
    }
}
