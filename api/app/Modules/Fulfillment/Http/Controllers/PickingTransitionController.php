<?php

namespace App\Modules\Fulfillment\Http\Controllers;

use App\Core\Orders\Http\RejectRequest;
use App\Modules\Fulfillment\Actions\AdvancePickingOrder;
use App\Modules\Fulfillment\Actions\RejectPickingOrder;
use App\Modules\Fulfillment\Actions\ShipPickingOrder;
use App\Modules\Fulfillment\Actions\SubmitPickingOrder;
use App\Modules\Fulfillment\Enums\PickingStatus;
use App\Modules\Fulfillment\Http\Resources\PickingOrderResource;
use App\Modules\Fulfillment\Models\PickingOrder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;

/**
 * Passaggi di stato degli ordini di prelievo (ADR 0007): ogni endpoint chiama la sua
 * Action, che verifica lo stato (409 invalid_transition), le regole di stock e registra
 * storico ed evento. Il ruolo è verificato dai permessi sulle rotte; la visibilità
 * dell'ordine dal binding di {picking}.
 */
class PickingTransitionController
{
    /**
     * POST /api/v1/picking-orders/{picking}/submit (agent proprietario).
     */
    public function submit(Request $request, PickingOrder $picking, SubmitPickingOrder $action): PickingOrderResource
    {
        if ($picking->agent_id !== self::userId($request)) {
            throw new AuthorizationException;
        }

        return PickingOrderController::detail($action->execute($picking, self::userId($request)));
    }

    /**
     * POST /api/v1/picking-orders/{picking}/start (operator): avvio della preparazione.
     */
    public function start(Request $request, PickingOrder $picking, AdvancePickingOrder $action): PickingOrderResource
    {
        return PickingOrderController::detail($action->execute($picking, PickingStatus::InPreparation, self::userId($request)));
    }

    /**
     * POST /api/v1/picking-orders/{picking}/prepare (operator): ordine preparato.
     */
    public function prepare(Request $request, PickingOrder $picking, AdvancePickingOrder $action): PickingOrderResource
    {
        return PickingOrderController::detail($action->execute($picking, PickingStatus::Prepared, self::userId($request)));
    }

    /**
     * POST /api/v1/picking-orders/{picking}/ship (operator): spedizione al cliente.
     */
    public function ship(Request $request, PickingOrder $picking, ShipPickingOrder $action): PickingOrderResource
    {
        return PickingOrderController::detail($action->execute($picking, self::userId($request)));
    }

    /**
     * POST /api/v1/picking-orders/{picking}/reject (operator), con motivo facoltativo.
     */
    public function reject(RejectRequest $request, PickingOrder $picking, RejectPickingOrder $action): PickingOrderResource
    {
        return PickingOrderController::detail($action->execute($picking, $request->reason(), self::userId($request)));
    }

    /**
     * Id dell'utente autenticato.
     */
    private static function userId(Request $request): int
    {
        return (int) $request->user()?->getAuthIdentifier();
    }
}
