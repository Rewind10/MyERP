<?php

namespace App\Modules\Replenishment\Services;

use App\Modules\Replenishment\Enums\ReplenishmentStatus;
use App\Modules\Replenishment\Models\ReplenishmentOrderLine;

/**
 * Quantità "in arrivo" agli agent: somma delle righe degli ordini inviati, accettati e
 * spediti (in transito), per agent e articolo. È la parte del limite della giacenza
 * massima che appartiene a questo modulo; la usano i limiti e il contratto pubblico.
 */
class IncomingQuantities
{
    /**
     * Quantità in arrivo con chiave "agentId:articleId" (le coppie senza ordini mancano).
     * Una sola query.
     *
     * @param  array<int, int>  $agentIds
     * @param  array<int, int>  $articleIds
     * @param  int|null  $excludeOrderId  ordine da non contare (es. quello che si sta accettando)
     * @return array<string, string>
     */
    public function for(array $agentIds, array $articleIds, ?int $excludeOrderId = null): array
    {
        if ($agentIds === [] || $articleIds === []) {
            return [];
        }

        /** @var list<object{agent_id: int, article_id: int, total: string}> $rows */
        $rows = ReplenishmentOrderLine::query()
            ->join('replenishment_orders as orders', 'orders.id', '=', 'replenishment_order_lines.order_id')
            ->whereIn('orders.agent_id', array_values(array_unique($agentIds)))
            ->whereIn('orders.status', array_map(fn (ReplenishmentStatus $status) => $status->value, ReplenishmentStatus::inProgress()))
            ->whereIn('replenishment_order_lines.article_id', array_values(array_unique($articleIds)))
            ->when($excludeOrderId !== null, fn ($query) => $query->where('orders.id', '!=', $excludeOrderId))
            ->groupBy('orders.agent_id', 'replenishment_order_lines.article_id')
            ->toBase()
            ->selectRaw('orders.agent_id as agent_id, replenishment_order_lines.article_id as article_id, sum(replenishment_order_lines.quantity) as total')
            ->get()
            ->all();

        $result = [];
        foreach ($rows as $row) {
            $result["{$row->agent_id}:{$row->article_id}"] = (string) $row->total;
        }

        return $result;
    }
}
