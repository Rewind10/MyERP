<?php

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Http\Support\StockRelations;
use App\Modules\Inventory\Models\StockLevel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Rappresentazione di una giacenza: ubicazione (sede o hub con agent), articolo,
 * giacenza, impegnato e disponibile.
 *
 * Articolo e nome dell'agent appartengono ad altri moduli: li fornisce chi crea la
 * risorsa con withRelations() — StockLevelCollection per gli elenchi.
 *
 * @mixin StockLevel
 */
class StockLevelResource extends JsonResource
{
    private ?StockRelations $relations = null;

    /**
     * Imposta articoli e nomi letti tramite i contratti degli altri moduli.
     */
    public function withRelations(StockRelations $relations): static
    {
        $this->relations = $relations;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $relations = $this->relations ?? StockRelations::load([$this->article_id], [$this->agent_id]);

        return [
            'id' => $this->id,
            'location' => $this->isHeadquarters() ? 'headquarters' : 'hub',
            'article' => $relations->article($this->article_id),
            'warehouse' => WarehouseSummary::from($this->warehouse),
            'agent' => $relations->user($this->agent_id),
            'on_hand' => $this->on_hand,
            'reserved' => $this->reserved,
            'available' => $this->available,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
