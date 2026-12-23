<?php

namespace App\Modules\Replenishment\Http\Resources;

use App\Core\Orders\Http\OrderCollection;

/**
 * Elenco paginato di ordini di rifornimento (agent e hub letti per pagina in OrderCollection).
 */
class ReplenishmentOrderCollection extends OrderCollection
{
    /**
     * @var string
     */
    public $collects = ReplenishmentOrderResource::class;
}
