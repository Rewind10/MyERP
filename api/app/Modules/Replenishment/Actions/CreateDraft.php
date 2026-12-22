<?php

namespace App\Modules\Replenishment\Actions;

use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Replenishment\Enums\ReplenishmentStatus;
use App\Modules\Replenishment\Exceptions\AgentWithoutWarehouseException;
use App\Modules\Replenishment\Exceptions\DraftAlreadyExistsException;
use App\Modules\Replenishment\Models\ReplenishmentOrder;
use App\Modules\Replenishment\Models\ReplenishmentStatusChange;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Caso d'uso: l'agent apre la bozza di un ordine di rifornimento, destinata al suo hub.
 *
 * Una sola bozza per agent: se esiste già, 409 con l'id della bozza da riprendere. Il
 * vincolo è garantito anche dall'indice univoco su draft_agent_key, che intercetta due
 * richieste contemporanee.
 */
class CreateDraft
{
    public function __construct(private readonly UserDirectory $users) {}

    /**
     * @throws AgentWithoutWarehouseException se l'agent non è assegnato a un hub
     * @throws DraftAlreadyExistsException se l'agent ha già una bozza
     */
    public function execute(int $agentId, ?string $notes): ReplenishmentOrder
    {
        $warehouseId = $this->users->warehouseOf($agentId) ?? throw new AgentWithoutWarehouseException;
        $existing = self::draftOf($agentId);
        if ($existing !== null) {
            throw new DraftAlreadyExistsException($existing->id);
        }

        try {
            return DB::transaction(function () use ($agentId, $warehouseId, $notes) {
                $order = ReplenishmentOrder::query()->create([
                    'agent_id' => $agentId,
                    'warehouse_id' => $warehouseId,
                    'status' => ReplenishmentStatus::Draft,
                    'notes' => $notes,
                ]);
                ReplenishmentStatusChange::query()->create([
                    'order_id' => $order->id,
                    'from_status' => null,
                    'to_status' => ReplenishmentStatus::Draft,
                    'user_id' => $agentId,
                ]);

                return $order;
            });
        } catch (UniqueConstraintViolationException) {
            throw new DraftAlreadyExistsException(self::draftOf($agentId)->id ?? 0);
        }
    }

    /**
     * Bozza dell'agent, se c'è.
     */
    private static function draftOf(int $agentId): ?ReplenishmentOrder
    {
        return ReplenishmentOrder::query()
            ->where('agent_id', $agentId)
            ->where('status', ReplenishmentStatus::Draft)
            ->first();
    }
}
