<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Article;
use App\Modules\Inventory\Contracts\StockDirectory;
use App\Modules\Inventory\Data\StockLevelSummary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Rappresentazione di un articolo, con categoria e unità di misura (sempre caricate
 * dal modello). `assignments_count` compare solo negli elenchi che lo calcolano.
 *
 * `headquarters_stock` (giacenza, impegnato e disponibile della sede) appartiene al
 * modulo Inventory: negli elenchi lo fornisce ArticleCollection con withStock(), per
 * una pagina intera in una sola chiamata; per il singolo articolo si legge qui.
 *
 * @mixin Article
 */
class ArticleResource extends JsonResource
{
    private ?StockLevelSummary $stock = null;

    /**
     * Imposta la giacenza della sede letta tramite il contratto StockDirectory.
     */
    public function withStock(StockLevelSummary $stock): static
    {
        $this->stock = $stock;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $stock = $this->stock ?? app(StockDirectory::class)->headquartersLevels([$this->id])[$this->id];

        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'description' => $this->description,
            'category' => ['id' => $this->category->id, 'name' => $this->category->name],
            'unit' => [
                'id' => $this->unit->id,
                'code' => $this->unit->code,
                'name' => $this->unit->name,
                'decimals' => $this->unit->decimals,
            ],
            'barcode' => $this->barcode,
            'is_active' => $this->is_active,
            'assignments_count' => $this->whenCounted('assignments'),
            'headquarters_stock' => $stock->toArray(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
