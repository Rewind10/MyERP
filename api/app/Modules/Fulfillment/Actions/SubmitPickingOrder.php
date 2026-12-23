<?php

namespace App\Modules\Fulfillment\Actions;

use App\Core\Orders\Exceptions\AgentWithoutWarehouseException;
use App\Core\Orders\Exceptions\EmptyOrderException;
use App\Core\Orders\OrderWorkflow;
use App\Modules\Customers\Contracts\CustomerDirectory;
use App\Modules\Fulfillment\Enums\PickingStatus;
use App\Modules\Fulfillment\Exceptions\CustomerNotAvailableException;
use App\Modules\Fulfillment\Exceptions\PickingLimitExceededException;
use App\Modules\Fulfillment\Models\PickingOrder;
use App\Modules\Fulfillment\Services\PickingLimits;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Inventory\Contracts\StockLedger;
use App\Modules\Inventory\Exceptions\InsufficientStockException;
use Illuminate\Support\Facades\DB;

/**
 * Caso d'uso: l'agent invia l'ordine di prelievo all'hub.
 *
 * Verifica righe, cliente (attivo e associato all'agent) e disponibile; aggiorna l'hub
 * (quello attuale dell'agent) e l'indirizzo di spedizione copiato dal cliente; assegna il
 * numero (PRE-2026-00001) e impegna la merce nella giacenza dell'agent tramite StockLedger.
 */
class SubmitPickingOrder
{
    public function __construct(
        private readonly OrderWorkflow $workflow,
        private readonly PickingLimits $limits,
        private readonly StockLedger $stock,
        private readonly UserDirectory $users,
        private readonly CustomerDirectory $customers,
    ) {}

    /**
     * @throws EmptyOrderException se l'ordine non ha righe
     * @throws CustomerNotAvailableException se il cliente non è più attivo o dell'agent
     * @throws PickingLimitExceededException se una riga supera il disponibile
     * @throws InsufficientStockException se nel frattempo il disponibile è sceso
     * @throws AgentWithoutWarehouseException se l'agent non è più assegnato a un hub
     */
    public function execute(PickingOrder $order, ?int $userId): PickingOrder
    {
        return DB::transaction(function () use ($order, $userId) {
            $order = $this->workflow->lockFor($order, PickingStatus::Submitted);

            if ($order->lines->isEmpty()) {
                throw new EmptyOrderException;
            }
            $customer = $this->customers->summariesByIds([$order->customer_id])[$order->customer_id] ?? null;
            if ($customer === null || ! $this->customers->isActiveCustomerOf($order->customer_id, $order->agent_id)) {
                throw new CustomerNotAvailableException;
            }
            $this->limits->assertWithin($order);

            $warehouseId = $this->users->warehouseOf($order->agent_id) ?? throw new AgentWithoutWarehouseException;
            $this->stock->reserveAtHub($warehouseId, $order->agent_id, $order->quantities(), PickingOrder::referenceType(), $order->id, $userId);

            return $this->workflow->transition($order, PickingStatus::Submitted, $userId, attributes: [
                'warehouse_id' => $warehouseId,
                ...PickingOrder::customerAttributes($customer),
                ...$this->workflow->nextNumber($order),
            ]);
        });
    }
}
