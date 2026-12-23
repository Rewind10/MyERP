<?php

namespace App\Modules\Replenishment\Events;

use App\Core\Orders\Events\OrderEvent;

/**
 * Base degli eventi di dominio degli ordini di rifornimento (dati e invio dopo il commit
 * in OrderEvent).
 */
abstract class ReplenishmentOrderEvent extends OrderEvent {}
