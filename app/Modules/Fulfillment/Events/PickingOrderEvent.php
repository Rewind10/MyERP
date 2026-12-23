<?php

namespace App\Modules\Fulfillment\Events;

use App\Core\Orders\Events\OrderEvent;

/**
 * Base degli eventi di dominio degli ordini di prelievo (dati e invio dopo il commit in
 * OrderEvent).
 */
abstract class PickingOrderEvent extends OrderEvent {}
