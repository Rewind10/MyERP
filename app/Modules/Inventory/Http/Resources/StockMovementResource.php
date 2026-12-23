<?php

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Http\Support\StockRelations;
use App\Modules\Inventory\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Rappresentazione di un movimento di magazzino: tipo e causale, ubicazione, articolo,
 * variazioni con segno, giacenza risultante, nota, autore e data.
 *
 * Articolo e nomi di agent e autore li fornisce chi crea la risorsa con withRelations()
 * — StockMovementCollection per gli elenchi.
 *
 * @mixin StockMovement
 */
class StockMovementResource extends JsonResource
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
        $relations = $this->relations ?? StockRelations::load([$this->article_id], [$this->agent_id, $this->user_id]);

        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'reason' => $this->reason?->value,
            'location' => $this->warehouse_id === null ? 'headquarters' : 'hub',
            'article' => $relations->article($this->article_id),
            'warehouse' => WarehouseSummary::from($this->warehouse),
            'agent' => $relations->user($this->agent_id),
            'on_hand_change' => $this->on_hand_change,
            'reserved_change' => $this->reserved_change,
            'on_hand_after' => $this->on_hand_after,
            'note' => $this->note,
            'user' => $relations->user($this->user_id),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
