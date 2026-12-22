<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Inventory\Contracts\StockDirectory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Elenco paginato di articoli: le giacenze della sede di tutta la pagina si leggono
 * con UNA chiamata al contratto StockDirectory del modulo Inventory.
 */
class ArticleCollection extends ResourceCollection
{
    /**
     * @var string
     */
    public $collects = ArticleResource::class;

    /**
     * @return array<int, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var list<int> $articleIds */
        $articleIds = $this->collection->map(fn (ArticleResource $article) => $article->id)->all();
        $stock = app(StockDirectory::class)->headquartersLevels($articleIds);

        return $this->collection
            ->map(fn (ArticleResource $article) => $article->withStock($stock[$article->id])->toArray($request))
            ->all();
    }
}
