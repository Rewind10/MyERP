<?php

namespace App\Modules\Replenishment\Services;

use App\Core\Support\Quantity;
use App\Modules\Replenishment\Contracts\ReplenishmentDirectory;

/**
 * Implementazione del contratto ReplenishmentDirectory sulle tabelle del modulo.
 */
class EloquentReplenishmentDirectory implements ReplenishmentDirectory
{
    public function __construct(private readonly IncomingQuantities $incoming) {}

    /**
     * {@inheritDoc}
     */
    public function incomingQuantities(array $agentIds, array $articleIds): array
    {
        return array_map(fn (string $total) => Quantity::normalize($total), $this->incoming->for($agentIds, $articleIds));
    }
}
