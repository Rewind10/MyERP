<?php

namespace App\Modules\Replenishment\Services;

use App\Core\Support\Quantity;
use App\Modules\Catalog\Contracts\ArticleDirectory;
use App\Modules\Inventory\Contracts\StockDirectory;
use App\Modules\Replenishment\Data\LineLimit;
use App\Modules\Replenishment\Exceptions\LimitExceededException;
use App\Modules\Replenishment\Models\ReplenishmentOrder;

/**
 * Doppio limite degli ordini di rifornimento, calcolato per articolo:
 *
 * - giacenza dell'agent + in arrivo + quantità richiesta ≤ giacenza massima assegnata;
 * - quantità richiesta ≤ disponibile della sede.
 *
 * Assegnazioni (Catalog) e giacenze (Inventory) si leggono tramite i contratti; le
 * quantità in arrivo dalle tabelle di questo modulo. I conti usano Quantity, mai i float.
 */
class ReplenishmentLimits
{
    public function __construct(
        private readonly ArticleDirectory $articles,
        private readonly StockDirectory $stock,
        private readonly IncomingQuantities $incoming,
    ) {}

    /**
     * Limiti di un agent per gli articoli indicati, per id dell'articolo.
     *
     * @param  array<int, int>  $articleIds
     * @param  int|null  $excludeOrderId  ordine da non contare tra quelli in corso
     * @return array<int, LineLimit>
     */
    public function forAgent(int $agentId, array $articleIds, ?int $excludeOrderId = null): array
    {
        if ($articleIds === []) {
            return [];
        }

        $assigned = $this->articles->assignedTo($agentId);
        $summaries = $this->articles->summariesByIds($articleIds);
        $agentStock = $this->stock->agentLevels([$agentId], $articleIds);
        $headquarters = $this->stock->headquartersLevels($articleIds);
        $incoming = $this->incoming->for([$agentId], $articleIds, $excludeOrderId);

        $limits = [];
        foreach ($articleIds as $articleId) {
            $key = "{$agentId}:{$articleId}";
            $maxStock = isset($assigned[$articleId]) ? Quantity::normalize($assigned[$articleId]) : null;
            $orderable = $maxStock !== null && ($summaries[$articleId]->isActive ?? false);
            $onHand = isset($agentStock[$key]) ? $agentStock[$key]->onHand : '0.000';
            $incomingQuantity = Quantity::normalize($incoming[$key] ?? '0');
            $available = $headquarters[$articleId]->available;

            $remaining = $orderable
                ? Quantity::toThousandths((string) $maxStock) - Quantity::toThousandths($onHand) - Quantity::toThousandths($incomingQuantity)
                : 0;
            $maxOrderable = max(0, min($remaining, Quantity::toThousandths($available)));

            $limits[$articleId] = new LineLimit(
                orderable: $orderable,
                maxStock: $maxStock,
                onHand: $onHand,
                incoming: $incomingQuantity,
                headquartersAvailable: $available,
                maxOrderable: Quantity::fromThousandths($maxOrderable),
            );
        }

        return $limits;
    }

    /**
     * Verifica che ogni riga dell'ordine rientri nel doppio limite.
     *
     * @throws LimitExceededException con le righe da correggere
     */
    public function assertWithin(ReplenishmentOrder $order): void
    {
        $quantities = $order->quantities();
        $limits = $this->forAgent($order->agent_id, array_keys($quantities), $order->id);

        $violations = [];
        foreach ($quantities as $articleId => $quantity) {
            $limit = $limits[$articleId];
            if (! $limit->orderable || Quantity::toThousandths($quantity) > Quantity::toThousandths($limit->maxOrderable)) {
                $violations[$articleId] = ['requested' => $quantity, 'limit' => $limit];
            }
        }

        if ($violations !== []) {
            throw new LimitExceededException($violations);
        }
    }
}
