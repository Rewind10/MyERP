<?php

namespace App\Modules\Fulfillment\Services;

use App\Core\Support\Quantity;
use App\Modules\Fulfillment\Exceptions\PickingLimitExceededException;
use App\Modules\Fulfillment\Models\PickingOrder;
use App\Modules\Inventory\Contracts\StockDirectory;

/**
 * Limite degli ordini di prelievo: ogni riga non può superare il disponibile dell'agent
 * nel suo hub (giacenza − impegnato), letto con il contratto StockDirectory di Inventory.
 * Il controllo definitivo lo ripete StockLedger con le righe di giacenza bloccate.
 */
class PickingLimits
{
    public function __construct(private readonly StockDirectory $stock) {}

    /**
     * Disponibile dell'agent per gli articoli indicati, per id dell'articolo
     * ("0.000" se non ne ha).
     *
     * @param  array<int, int>  $articleIds
     * @return array<int, string>
     */
    public function availableFor(int $agentId, array $articleIds): array
    {
        $levels = $this->stock->agentLevels([$agentId], $articleIds);

        $available = [];
        foreach ($articleIds as $articleId) {
            $available[$articleId] = $levels["{$agentId}:{$articleId}"]->available ?? '0.000';
        }

        return $available;
    }

    /**
     * Verifica che ogni riga dell'ordine rientri nel disponibile.
     *
     * @throws PickingLimitExceededException con le righe da correggere
     */
    public function assertWithin(PickingOrder $order): void
    {
        $quantities = $order->quantities();
        $available = $this->availableFor($order->agent_id, array_keys($quantities));

        $violations = [];
        foreach ($quantities as $articleId => $quantity) {
            if (Quantity::toThousandths($quantity) > Quantity::toThousandths($available[$articleId])) {
                $violations[$articleId] = ['requested' => $quantity, 'available' => $available[$articleId]];
            }
        }

        if ($violations !== []) {
            throw new PickingLimitExceededException($violations);
        }
    }
}
