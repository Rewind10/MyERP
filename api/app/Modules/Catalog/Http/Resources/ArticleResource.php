<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Rappresentazione di un articolo, con categoria e unità di misura (sempre caricate
 * dal modello). `assignments_count` compare solo negli elenchi che lo calcolano.
 *
 * @mixin Article
 */
class ArticleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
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
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
