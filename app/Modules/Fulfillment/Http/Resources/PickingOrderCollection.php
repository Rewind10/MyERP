<?php

namespace App\Modules\Fulfillment\Http\Resources;

use App\Core\Orders\Http\OrderCollection;

/**
 * Elenco paginato di ordini di prelievo (agent e hub letti per pagina in OrderCollection).
 */
class PickingOrderCollection extends OrderCollection
{
    /**
     * @var string
     */
    public $collects = PickingOrderResource::class;
}
