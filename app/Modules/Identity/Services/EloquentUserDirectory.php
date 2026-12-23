<?php

namespace App\Modules\Identity\Services;

use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Identity\Data\AgentSummary;
use App\Modules\Identity\Enums\UserRole;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Implementazione del contratto UserDirectory sui modelli del modulo Identity.
 */
class EloquentUserDirectory implements UserDirectory
{
    /**
     * {@inheritDoc}
     */
    public function countActiveInWarehouse(int $warehouseId): int
    {
        return User::query()
            ->where('is_active', true)
            ->whereHas('profile', fn (Builder $query) => $query->where('warehouse_id', $warehouseId))
            ->count();
    }

    /**
     * {@inheritDoc}
     */
    public function isActiveAgent(int $userId): bool
    {
        return User::query()
            ->whereKey($userId)
            ->where('role_id', Role::idFor(UserRole::Agent))
            ->where('is_active', true)
            ->exists();
    }

    /**
     * {@inheritDoc}
     */
    public function activeAgentIds(): array
    {
        /** @var list<int> $ids */
        $ids = User::query()
            ->where('role_id', Role::idFor(UserRole::Agent))
            ->where('is_active', true)
            ->orderBy('id')
            ->pluck('id')
            ->all();

        return $ids;
    }

    /**
     * {@inheritDoc}
     */
    public function agentsByIds(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        return User::query()
            ->whereKey(array_values(array_unique($userIds)))
            ->where('role_id', Role::idFor(UserRole::Agent))
            ->get()
            ->mapWithKeys(fn (User $user) => [$user->id => new AgentSummary(
                id: $user->id,
                name: $user->name,
                isActive: $user->is_active,
                warehouseId: $user->profile?->warehouse_id,
            )])
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    public function namesByIds(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        return User::query()
            ->whereKey(array_values(array_unique($userIds)))
            ->get()
            ->mapWithKeys(fn (User $user) => [$user->id => $user->name])
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    public function warehouseOf(int $userId): ?int
    {
        return User::query()->find($userId)?->profile?->warehouse_id;
    }
}
