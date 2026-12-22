<?php

namespace App\Modules\Replenishment\Events;

/**
 * Ordine di rifornimento ricevuto dall'operator dell'hub (merce nella giacenza dell'agent).
 */
class ReplenishmentOrderReceived extends ReplenishmentOrderEvent {}
