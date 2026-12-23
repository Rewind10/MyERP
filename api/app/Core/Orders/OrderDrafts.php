<?php

namespace App\Core\Orders;

use App\Core\Orders\Exceptions\AgentWithoutWarehouseException;
use App\Core\Orders\Exceptions\DraftAlreadyExistsException;
use App\Core\Orders\Exceptions\OrderNotEditableException;
use App\Core\Orders\Models\OrderDocument;
use App\Modules\Identity\Contracts\UserDirectory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Bozze degli ordini, comuni a tutti i tipi: creazione (una sola bozza per agent, destinata
 * al suo hub) e regola per modificarle (solo l'agent che le ha create, solo finché sono
 * bozze). L'hub dell'agent si legge con il contratto UserDirectory del modulo Identity.
 */
class OrderDrafts
{
    public function __construct(
        private readonly OrderWorkflow $workflow,
        private readonly UserDirectory $users,
    ) {}

    /**
     * Crea la bozza di un ordine del tipo indicato.
     *
     * Se l'agent ha già una bozza: 409 con l'id della bozza da riprendere. Il vincolo è
     * garantito anche dall'indice univoco su draft_agent_key, che intercetta due richieste
     * contemporanee.
     *
     * @template TOrder of OrderDocument
     *
     * @param  class-string<TOrder>  $model
     * @param  array<string, mixed>  $attributes  attributi propri del tipo di ordine (note, cliente…)
     * @return TOrder
     *
     * @throws AgentWithoutWarehouseException se l'agent non è assegnato a un hub
     * @throws DraftAlreadyExistsException se l'agent ha già una bozza
     */
    public function create(string $model, int $agentId, array $attributes): OrderDocument
    {
        $warehouseId = $this->users->warehouseOf($agentId) ?? throw new AgentWithoutWarehouseException;
        $existing = self::draftOf($model, $agentId);
        if ($existing !== null) {
            throw new DraftAlreadyExistsException($existing);
        }

        try {
            return DB::transaction(function () use ($model, $agentId, $warehouseId, $attributes) {
                /** @var TOrder $order */
                $order = $model::query()->create([
                    ...$attributes,
                    'agent_id' => $agentId,
                    'warehouse_id' => $warehouseId,
                    'status' => $model::draftStatus(),
                ]);
                $this->workflow->record($order, null, $model::draftStatus(), $agentId);

                return $order;
            });
        } catch (UniqueConstraintViolationException) {
            throw new DraftAlreadyExistsException(self::draftOf($model, $agentId) ?? 0);
        }
    }

    /**
     * Verifica che l'ordine sia una bozza modificabile dall'utente.
     *
     * @throws AuthorizationException se l'utente non è l'agent dell'ordine (403)
     * @throws OrderNotEditableException se l'ordine non è più una bozza (409)
     */
    public static function assertEditable(OrderDocument $order, ?Authenticatable $user): void
    {
        if ($order->agent_id !== (int) $user?->getAuthIdentifier()) {
            throw new AuthorizationException;
        }
        if (! $order->status->isDraft()) {
            throw new OrderNotEditableException;
        }
    }

    /**
     * Id della bozza dell'agent, se c'è.
     *
     * @param  class-string<OrderDocument>  $model
     */
    private static function draftOf(string $model, int $agentId): ?int
    {
        $id = $model::query()
            ->where('agent_id', $agentId)
            ->where('status', $model::draftStatus())
            ->value('id');

        return $id !== null ? (int) $id : null;
    }
}
