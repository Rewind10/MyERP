<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Inventory\Contracts\StockDirectory;
use App\Modules\Inventory\Contracts\WarehouseDirectory;
use App\Modules\Replenishment\Contracts\ReplenishmentDirectory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Elenco paginato di assegnazioni.
 *
 * Agent, magazzini, giacenze e merce in arrivo di tutta la pagina si leggono con UNA chiamata per
 * contratto (Identity, Inventory e Replenishment): niente N+1 e nessun accesso alle tabelle di altri moduli.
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

        /** @var list<int> $articleIds */
        $articleIds = $this->collection->map(fn (ArticleAssignmentResource $a) => $a->article_id)->all();
        $stock = app(StockDirectory::class)->agentLevels($agentIds, $articleIds);
        $incoming = app(ReplenishmentDirectory::class)->incomingQuantities($agentIds, $articleIds);

        return $this->collection
            ->map(function (ArticleAssignmentResource $assignment) use ($request, $agents, $warehouseNames, $stock, $incoming) {
                $agent = $agents[$assignment->agent_id] ?? null;

                return $assignment
                    ->withAgent($agent, $agent?->warehouseId !== null ? ($warehouseNames[$agent->warehouseId] ?? null) : null)
                    ->withStock($stock["{$assignment->agent_id}:{$assignment->article_id}"] ?? null)
                    ->withIncoming($incoming["{$assignment->agent_id}:{$assignment->article_id}"] ?? null)
                    ->toArray($request);
            })
            ->all();
    }
}
