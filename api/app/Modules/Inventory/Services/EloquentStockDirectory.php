<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Contracts\StockDirectory;
use App\Modules\Inventory\Data\StockLevelSummary;
use App\Modules\Inventory\Models\StockLevel;
use App\Modules\Inventory\Models\StockMovement;
use Illuminate\Database\Query\Builder;

/**
 * Implementazione del contratto StockDirectory sui modelli del modulo Inventory.
 */
class EloquentStockDirectory implements StockDirectory
{
    /**
     * {@inheritDoc}
     */
    public function headquartersLevels(array $articleIds): array
    {
        if ($articleIds === []) {
            return [];
        }

        $levels = StockLevel::query()
            ->headquarters()
            ->whereIn('article_id', array_values(array_unique($articleIds)))
            ->get()
            ->keyBy('article_id');

        $result = [];
        foreach ($articleIds as $articleId) {
            $level = $levels->get($articleId);
            $result[$articleId] = $level instanceof StockLevel ? self::summary($level) : StockLevelSummary::empty();
        }

        return $result;
    }

    /**
     * {@inheritDoc}
     */
    public function agentLevels(array $agentIds, array $articleIds): array
    {
        if ($agentIds === [] || $articleIds === []) {
            return [];
        }

        return StockLevel::query()
            ->whereIn('agent_id', array_values(array_unique($agentIds)))
            ->whereIn('article_id', array_values(array_unique($articleIds)))
            ->get()
            ->mapWithKeys(fn (StockLevel $level) => ["{$level->agent_id}:{$level->article_id}" => self::summary($level)])
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    public function availableAtHeadquarters(int $articleId): string
    {
        return $this->headquartersLevels([$articleId])[$articleId]->available;
    }

    /**
     * {@inheritDoc}
     */
    public function hasMovements(int $articleId): bool
    {
        return StockMovement::query()->where('article_id', $articleId)->exists();
    }

    /**
     * {@inheritDoc}
     */
    public function agentAvailableQuery(string $agentColumn, string $articleColumn): Builder
    {
        return StockLevel::query()
            ->select('available')
            ->whereColumn('stock_levels.agent_id', $agentColumn)
            ->whereColumn('stock_levels.article_id', $articleColumn)
            ->toBase();
    }

    /**
     * Riepilogo di una riga di giacenza.
     */
    private static function summary(StockLevel $level): StockLevelSummary
    {
        return new StockLevelSummary($level->on_hand, $level->reserved, $level->available);
    }
}
