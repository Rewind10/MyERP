<?php

namespace App\Modules\Inventory\Services;

use App\Core\Support\Quantity;
use App\Modules\Inventory\Enums\AdjustmentReason;
use App\Modules\Inventory\Enums\StockMovementType;
use App\Modules\Inventory\Exceptions\AdjustmentWithoutChangeException;
use App\Modules\Inventory\Exceptions\StockBelowReservedException;
use App\Modules\Inventory\Models\StockLevel;
use App\Modules\Inventory\Models\StockMovement;
use Illuminate\Support\Facades\DB;

/**
 * Unico punto in cui cambiano le giacenze (ADR 0006).
 *
 * Ogni variazione avviene in transazione, con la riga di giacenza bloccata
 * (SELECT … FOR UPDATE), e registra il movimento corrispondente: giacenza e registro
 * non possono divergere e due operazioni contemporanee sullo stesso articolo si
 * eseguono una dopo l'altra. Le righe mancanti si creano a zero prima del blocco.
 *
 * Con gli ordini (passi 5 e 6) che toccano più righe, i blocchi andranno acquisiti
 * in ordine di id, per evitare attese incrociate (deadlock).
 *
 * I conti sulle quantità usano Quantity (millesimi interi), mai i float.
 */
class StockService
{
    /**
     * Rettifica inventariale della sede: la giacenza diventa la quantità contata e si
     * registra un movimento con la differenza.
     *
     * @param  string  $counted  quantità contata, già validata nei decimali dell'unità
     *
     * @throws AdjustmentWithoutChangeException se la quantità contata coincide con la giacenza
     * @throws StockBelowReservedException se la quantità contata è minore dell'impegnato
     */
    public function adjustHeadquarters(
        int $articleId,
        string $counted,
        AdjustmentReason $reason,
        ?string $note,
        ?int $userId,
    ): StockMovement {
        return DB::transaction(function () use ($articleId, $counted, $reason, $note, $userId) {
            $level = $this->lockLevel($articleId, null, null);
            $countedThousandths = Quantity::toThousandths($counted);
            $change = $countedThousandths - Quantity::toThousandths($level->on_hand);

            if ($change === 0) {
                throw new AdjustmentWithoutChangeException;
            }
            if ($countedThousandths < Quantity::toThousandths($level->reserved)) {
                throw new StockBelowReservedException($level->reserved);
            }

            return $this->record($level, $change, StockMovementType::Adjustment, $reason, $note, $userId);
        });
    }

    /**
     * Giacenza iniziale (dati di esempio): aggiunge la quantità alla sede
     * (hub e agent vuoti) o alla giacenza di un agent nel suo hub.
     * Con quantità zero crea solo la riga di giacenza, senza movimento.
     */
    public function addInitialStock(int $articleId, ?int $warehouseId, ?int $agentId, string $quantity): StockLevel
    {
        return DB::transaction(function () use ($articleId, $warehouseId, $agentId, $quantity) {
            $level = $this->lockLevel($articleId, $warehouseId, $agentId);
            $change = Quantity::toThousandths($quantity);

            if ($change > 0) {
                $this->record($level, $change, StockMovementType::InitialLoad, null, null, null);
            }

            return $level;
        });
    }

    /**
     * Riga di giacenza bloccata per l'aggiornamento, creata a zero se manca.
     *
     * L'inserimento "se non esiste" sfrutta l'indice univoco: con due richieste
     * contemporanee una sola riga viene creata e l'altra viene ignorata.
     * Va chiamato dentro una transazione.
     */
    private function lockLevel(int $articleId, ?int $warehouseId, ?int $agentId): StockLevel
    {
        $now = now();
        StockLevel::query()->insertOrIgnore([
            'article_id' => $articleId,
            'warehouse_id' => $warehouseId,
            'agent_id' => $agentId,
            'on_hand' => 0,
            'reserved' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return StockLevel::query()
            ->where('article_id', $articleId)
            ->where('warehouse_key', $warehouseId ?? 0)
            ->where('agent_key', $agentId ?? 0)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Applica una variazione di giacenza alla riga bloccata e ne registra il movimento.
     *
     * @param  int  $onHandChange  variazione di giacenza in millesimi, con segno
     */
    private function record(
        StockLevel $level,
        int $onHandChange,
        StockMovementType $type,
        ?AdjustmentReason $reason,
        ?string $note,
        ?int $userId,
    ): StockMovement {
        $onHandAfter = Quantity::fromThousandths(Quantity::toThousandths($level->on_hand) + $onHandChange);
        $level->update(['on_hand' => $onHandAfter]);

        return StockMovement::query()->create([
            'stock_level_id' => $level->id,
            'article_id' => $level->article_id,
            'warehouse_id' => $level->warehouse_id,
            'agent_id' => $level->agent_id,
            'type' => $type,
            'reason' => $reason,
            'on_hand_change' => Quantity::fromThousandths($onHandChange),
            'reserved_change' => '0.000',
            'on_hand_after' => $onHandAfter,
            'note' => $note,
            'user_id' => $userId,
        ]);
    }
}
