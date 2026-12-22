<?php

namespace App\Modules\Inventory\Services;

use App\Core\Support\Quantity;
use App\Modules\Inventory\Contracts\StockLedger;
use App\Modules\Inventory\Enums\AdjustmentReason;
use App\Modules\Inventory\Enums\StockMovementType;
use App\Modules\Inventory\Exceptions\AdjustmentWithoutChangeException;
use App\Modules\Inventory\Exceptions\InsufficientStockException;
use App\Modules\Inventory\Exceptions\StockBelowReservedException;
use App\Modules\Inventory\Models\StockLevel;
use App\Modules\Inventory\Models\StockMovement;
use Illuminate\Support\Facades\DB;

/**
 * Unico punto in cui cambiano le giacenze (ADR 0006), anche per conto di altri moduli
 * tramite il contratto StockLedger.
 *
 * Ogni variazione avviene in transazione, con le righe di giacenza bloccate
 * (SELECT … FOR UPDATE) e acquisite sempre in ordine di id, così due operazioni
 * contemporanee sugli stessi articoli si eseguono una dopo l'altra senza attese
 * incrociate (deadlock). Ogni variazione registra il movimento corrispondente: giacenza
 * e registro non possono divergere. Le righe mancanti si creano a zero prima del blocco.
 *
 * I conti sulle quantità usano Quantity (millesimi interi), mai i float.
 */
class StockService implements StockLedger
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
            $level = $this->lockLevels([$articleId], null, null)[$articleId];
            $countedThousandths = Quantity::toThousandths($counted);
            $change = $countedThousandths - Quantity::toThousandths($level->on_hand);

            if ($change === 0) {
                throw new AdjustmentWithoutChangeException;
            }
            if ($countedThousandths < Quantity::toThousandths($level->reserved)) {
                throw new StockBelowReservedException($level->reserved);
            }

            return $this->record($level, $change, 0, StockMovementType::Adjustment, [
                'reason' => $reason,
                'note' => $note,
                'user_id' => $userId,
            ]);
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
            $level = $this->lockLevels([$articleId], $warehouseId, $agentId)[$articleId];
            $change = Quantity::toThousandths($quantity);

            if ($change > 0) {
                $this->record($level, $change, 0, StockMovementType::InitialLoad, []);
            }

            return $level;
        });
    }

    /**
     * {@inheritDoc}
     */
    public function reserveAtHeadquarters(array $quantities, string $referenceType, int $referenceId, ?int $userId): void
    {
        DB::transaction(function () use ($quantities, $referenceType, $referenceId, $userId) {
            $levels = $this->lockLevels(array_keys($quantities), null, null);

            $short = array_keys(array_filter(
                $quantities,
                fn (string $quantity, int $articleId) => Quantity::toThousandths($levels[$articleId]->available) < Quantity::toThousandths($quantity),
                ARRAY_FILTER_USE_BOTH,
            ));
            if ($short !== []) {
                throw new InsufficientStockException($short);
            }

            foreach ($quantities as $articleId => $quantity) {
                $this->record($levels[$articleId], 0, Quantity::toThousandths($quantity), StockMovementType::ReplenishmentReserved, [
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'user_id' => $userId,
                ]);
            }
        });
    }

    /**
     * {@inheritDoc}
     */
    public function shipFromHeadquarters(array $quantities, string $referenceType, int $referenceId, ?int $userId): void
    {
        DB::transaction(function () use ($quantities, $referenceType, $referenceId, $userId) {
            $levels = $this->lockLevels(array_keys($quantities), null, null);

            $short = array_keys(array_filter(
                $quantities,
                fn (string $quantity, int $articleId) => Quantity::toThousandths($levels[$articleId]->reserved) < Quantity::toThousandths($quantity),
                ARRAY_FILTER_USE_BOTH,
            ));
            if ($short !== []) {
                throw new InsufficientStockException($short);
            }

            foreach ($quantities as $articleId => $quantity) {
                $change = Quantity::toThousandths($quantity);
                $this->record($levels[$articleId], -$change, -$change, StockMovementType::ReplenishmentShipped, [
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'user_id' => $userId,
                ]);
            }
        });
    }

    /**
     * {@inheritDoc}
     */
    public function receiveAtHub(int $warehouseId, int $agentId, array $quantities, string $referenceType, int $referenceId, ?int $userId): void
    {
        DB::transaction(function () use ($warehouseId, $agentId, $quantities, $referenceType, $referenceId, $userId) {
            $levels = $this->lockLevels(array_keys($quantities), $warehouseId, $agentId);

            foreach ($quantities as $articleId => $quantity) {
                $this->record($levels[$articleId], Quantity::toThousandths($quantity), 0, StockMovementType::ReplenishmentReceived, [
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'user_id' => $userId,
                ]);
            }
        });
    }

    /**
     * Righe di giacenza di un'ubicazione per gli articoli indicati, bloccate per
     * l'aggiornamento in ordine di id e create a zero se mancano.
     *
     * L'inserimento "se non esiste" sfrutta l'indice univoco: con due richieste
     * contemporanee una sola riga viene creata e l'altra viene ignorata.
     * Va chiamato dentro una transazione.
     *
     * @param  array<int, int>  $articleIds
     * @return array<int, StockLevel> righe per id dell'articolo
     */
    private function lockLevels(array $articleIds, ?int $warehouseId, ?int $agentId): array
    {
        $now = now();
        StockLevel::query()->insertOrIgnore(array_map(fn (int $articleId) => [
            'article_id' => $articleId,
            'warehouse_id' => $warehouseId,
            'agent_id' => $agentId,
            'on_hand' => 0,
            'reserved' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ], array_values($articleIds)));

        /** @var array<int, StockLevel> $levels */
        $levels = StockLevel::query()
            ->whereIn('article_id', $articleIds)
            ->where('warehouse_key', $warehouseId ?? 0)
            ->where('agent_key', $agentId ?? 0)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('article_id')
            ->all();

        return $levels;
    }

    /**
     * Applica le variazioni alla riga bloccata e ne registra il movimento.
     *
     * @param  int  $onHandChange  variazione di giacenza in millesimi, con segno
     * @param  int  $reservedChange  variazione di impegnato in millesimi, con segno
     * @param  array<string, mixed>  $attributes  causale, nota, riferimento e autore del movimento
     */
    private function record(
        StockLevel $level,
        int $onHandChange,
        int $reservedChange,
        StockMovementType $type,
        array $attributes,
    ): StockMovement {
        $onHandAfter = Quantity::fromThousandths(Quantity::toThousandths($level->on_hand) + $onHandChange);
        $reservedAfter = Quantity::fromThousandths(Quantity::toThousandths($level->reserved) + $reservedChange);
        $level->update(['on_hand' => $onHandAfter, 'reserved' => $reservedAfter]);

        return StockMovement::query()->create([
            ...$attributes,
            'stock_level_id' => $level->id,
            'article_id' => $level->article_id,
            'warehouse_id' => $level->warehouse_id,
            'agent_id' => $level->agent_id,
            'type' => $type,
            'on_hand_change' => Quantity::fromThousandths($onHandChange),
            'reserved_change' => Quantity::fromThousandths($reservedChange),
            'on_hand_after' => $onHandAfter,
        ]);
    }
}
