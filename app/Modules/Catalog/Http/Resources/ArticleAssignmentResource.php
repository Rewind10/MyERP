<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\ArticleAssignment;
use App\Modules\Identity\Data\AgentSummary;
use App\Modules\Inventory\Data\StockLevelSummary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Rappresentazione di un'assegnazione: articolo (con unità di misura), agent
 * (con il suo magazzino) e giacenza massima.
 *
 * I dati dell'agent appartengono al modulo Identity e il nome del magazzino al modulo
 * Inventory: non si leggono qui (sarebbero query per ogni riga), li fornisce chi crea
 * la risorsa con withAgent() — ArticleAssignmentCollection per gli elenchi.
 * Allo stesso modo `stock` (giacenza, impegnato e disponibile dell'agent nel suo hub,
 * zero se non ha ancora giacenza) arriva dal modulo Inventory con withStock(), e
 * `incoming` (merce in arrivo con gli ordini di rifornimento in corso) dal modulo
 * Replenishment con withIncoming().
 *
 * @mixin ArticleAssignment
 */
class ArticleAssignmentResource extends JsonResource
{
    private ?AgentSummary $agent = null;

    private ?string $warehouseName = null;

    private ?StockLevelSummary $stock = null;

    private ?string $incoming = null;

    /**
     * Imposta i dati dell'agent e il nome del suo magazzino.
     */
    public function withAgent(?AgentSummary $agent, ?string $warehouseName): static
    {
        $this->agent = $agent;
        $this->warehouseName = $warehouseName;

        return $this;
    }

    /**
     * Imposta la giacenza dell'agent per l'articolo.
     */
    public function withStock(?StockLevelSummary $stock): static
    {
        $this->stock = $stock;

        return $this;
    }

    /**
     * Imposta la quantità in arrivo all'agent per l'articolo.
     */
    public function withIncoming(?string $incoming): static
    {
        $this->incoming = $incoming;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $article = $this->article;

        return [
            'id' => $this->id,
            'article' => [
                'id' => $article->id,
                'sku' => $article->sku,
                'name' => $article->name,
                'is_active' => $article->is_active,
                'category' => $article->category->name,
                'unit' => ['code' => $article->unit->code, 'decimals' => $article->unit->decimals],
            ],
            'agent' => [
                'id' => $this->agent_id,
                'name' => $this->agent?->name,
                'is_active' => $this->agent?->isActive,
                'warehouse' => $this->agent?->warehouseId !== null
                    ? ['id' => $this->agent->warehouseId, 'name' => $this->warehouseName]
                    : null,
            ],
            'max_stock' => $this->max_stock,
            'stock' => ($this->stock ?? StockLevelSummary::empty())->toArray(),
            'incoming' => $this->incoming ?? '0.000',
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
