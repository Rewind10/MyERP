<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Rappresentazione di un'unità di misura. `articles_count` compare solo negli elenchi
 * che lo calcolano: il front-end lo usa per sapere se i decimali sono ancora modificabili.
 *
 * @mixin Unit
 */
class UnitResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'decimals' => $this->decimals,
            'is_active' => $this->is_active,
            'articles_count' => $this->whenCounted('articles'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
