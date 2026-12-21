<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Inventory\Contracts\WarehouseDirectory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Elenco paginato di assegnazioni.
 *
 * Agent e magazzini di tutta la pagina si leggono con UNA chiamata per contratto
 * (Identity e Inventory): niente N+1 e nessun accesso alle tabelle di altri moduli.
 */
class ArticleAssignmentCollection extends ResourceCollection
{
    /**
     * @var string
     */
    public $collects = ArticleAssignmentResource::class;

    /**
     * @return array<int, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var list<int> $agentIds */
        $agentIds = $this->collection->map(fn (ArticleAssignmentResource $a) => $a->agent_id)->all();
        $agents = app(UserDirectory::class)->agentsByIds($agentIds);

        $warehouseIds = array_values(array_filter(array_map(fn ($agent) => $agent->warehouseId, $agents)));
        $warehouseNames = app(WarehouseDirectory::class)->namesByIds($warehouseIds);

        return $this->collection
            ->map(function (ArticleAssignmentResource $assignment) use ($request, $agents, $warehouseNames) {
                $agent = $agents[$assignment->agent_id] ?? null;

                return $assignment
                    ->withAgent($agent, $agent?->warehouseId !== null ? ($warehouseNames[$agent->warehouseId] ?? null) : null)
                    ->toArray($request);
            })
            ->all();
    }
}
