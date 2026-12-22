<?php

namespace App\Modules\Replenishment\Http\Controllers;

use App\Modules\Replenishment\Actions\AcceptOrder;
use App\Modules\Replenishment\Actions\ReceiveOrder;
use App\Modules\Replenishment\Actions\RejectOrder;
use App\Modules\Replenishment\Actions\ShipOrder;
use App\Modules\Replenishment\Actions\SubmitOrder;
use App\Modules\Replenishment\Http\Requests\RejectRequest;
use App\Modules\Replenishment\Http\Resources\ReplenishmentOrderResource;
use App\Modules\Replenishment\Models\ReplenishmentOrder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;

/**
 * Passaggi di stato degli ordini di rifornimento (ADR 0007): ogni endpoint chiama la sua
 * Action, che verifica lo stato (409 invalid_transition), le regole di stock e registra
 * storico ed evento. Il ruolo è verificato dai permessi sulle rotte; la visibilità
 * dell'ordine dal binding di {order}.
 */
class ReplenishmentTransitionController
{
    /**
     * POST /api/v1/replenishment-orders/{order}/submit (agent proprietario).
     */
    public function submit(Request $request, ReplenishmentOrder $order, SubmitOrder $action): ReplenishmentOrderResource
    {
        if ($order->agent_id !== self::userId($request)) {
            throw new AuthorizationException;
        }

        return ReplenishmentOrderController::detail($action->execute($order, self::userId($request)));
    }

    /**
     * POST /api/v1/replenishment-orders/{order}/accept (admin).
     */
    public function accept(Request $request, ReplenishmentOrder $order, AcceptOrder $action): ReplenishmentOrderResource
    {
        return ReplenishmentOrderController::detail($action->execute($order, self::userId($request)));
    }

    /**
     * POST /api/v1/replenishment-orders/{order}/reject (admin), con motivo facoltativo.
     */
    public function reject(RejectRequest $request, ReplenishmentOrder $order, RejectOrder $action): ReplenishmentOrderResource
    {
        return ReplenishmentOrderController::detail($action->execute($order, $request->reason(), self::userId($request)));
    }

    /**
     * POST /api/v1/replenishment-orders/{order}/ship (admin).
     */
    public function ship(Request $request, ReplenishmentOrder $order, ShipOrder $action): ReplenishmentOrderResource
    {
        return ReplenishmentOrderController::detail($action->execute($order, self::userId($request)));
    }

    /**
     * POST /api/v1/replenishment-orders/{order}/receive (operator dell'hub).
     */
    public function receive(Request $request, ReplenishmentOrder $order, ReceiveOrder $action): ReplenishmentOrderResource
    {
        return ReplenishmentOrderController::detail($action->execute($order, self::userId($request)));
    }

    /**
     * Id dell'utente autenticato.
     */
    private static function userId(Request $request): int
    {
        return (int) $request->user()?->getAuthIdentifier();
    }
}
