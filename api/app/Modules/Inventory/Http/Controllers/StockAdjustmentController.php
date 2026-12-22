<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Modules\Inventory\Enums\AdjustmentReason;
use App\Modules\Inventory\Http\Requests\StockAdjustmentRequest;
use App\Modules\Inventory\Http\Resources\StockMovementResource;
use App\Modules\Inventory\Services\StockService;
use Illuminate\Http\JsonResponse;

/**
 * Rettifiche inventariali della sede (solo admin: permesso manage-stock sulle rotte).
 *
 * L'admin indica la quantità contata: StockService calcola la differenza con la
 * giacenza, la applica e registra il movimento. Il rifornimento della sede dai
 * fornitori non è gestito (la giacenza iniziale arriva dai dati di esempio).
 */
class StockAdjustmentController
{
    /**
     * POST /api/v1/stock-adjustments (201 con il movimento registrato).
     *
     * 409 adjustment_without_change se la quantità coincide con la giacenza,
     * 409 stock_below_reserved se è minore della quantità impegnata.
     */
    public function store(StockAdjustmentRequest $request, StockService $stock): JsonResponse
    {
        $note = $request->validated('note');

        $movement = $stock->adjustHeadquarters(
            articleId: $request->integer('article_id'),
            counted: (string) $request->validated('counted_quantity'),
            reason: AdjustmentReason::from((string) $request->validated('reason')),
            note: is_string($note) && trim($note) !== '' ? trim($note) : null,
            userId: (int) $request->user()?->getAuthIdentifier(),
        );

        return (new StockMovementResource($movement->load('warehouse')))->response()->setStatusCode(201);
    }
}
